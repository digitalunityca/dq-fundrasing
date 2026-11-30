<?php

namespace App\Actions\Stores;

use App\Enums\Locale;
use App\Enums\Permission;
use App\Enums\Province;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\PostalCode;
use App\Rules\UniqueStoreName;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a store and, for a Super Admin, the payment methods
 * it accepts. Payment methods come keyed by gateway:
 * ['stripe' => ['is_enabled' => true, 'secret_key' => …, 'webhook_secret' => …]].
 * A blank credential keeps the one already saved.
 */
class SaveStore
{
    use AsAction;

    /** @var list<string> */
    public const array LOCALIZED_FIELDS = ['opening_hours', 'pickup_instructions'];

    /**
     * @param  array{
     *     name: string, address: string, city: string, province: Province|string, postal_code: string,
     *     contact_email: string, phone: string,
     *     opening_hours_fr: string, opening_hours_en: string,
     *     pickup_instructions_fr?: ?string, pickup_instructions_en?: ?string,
     *     payment_methods?: array<string, array<string, mixed>>,
     * }  $data
     */
    public function handle(User $actor, array $data, ?Store $store = null): Store
    {
        $store ??= new Store;

        if (! $actor->can(Permission::ManageStores->value) || ($store->exists && ! $actor->canAccessStore($store))) {
            throw new AuthorizationException(__('You are not allowed to manage this store.'));
        }

        if (array_key_exists('payment_methods', $data) && ! $actor->isSuperAdmin()) {
            throw new AuthorizationException(__('Only a Super Admin can change the payment methods.'));
        }

        $data = $this->clean($data);
        $methods = PaymentMethod::query()->offered()->get()->keyBy(fn (PaymentMethod $method): string => $method->gateway->value);

        Validator::make($data, [
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u', new UniqueStoreName($store)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255', 'regex:/\pL/u'],
            'province' => ['required', Rule::enum(Province::class)],
            'postal_code' => ['required', 'string', new PostalCode],
            'contact_email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', new PhoneNumber],
            'opening_hours_fr' => ['required', 'string', 'max:1000'],
            'opening_hours_en' => ['required', 'string', 'max:1000'],
            'pickup_instructions_fr' => ['nullable', 'required_with:pickup_instructions_en', 'string', 'max:1000'],
            'pickup_instructions_en' => ['nullable', 'required_with:pickup_instructions_fr', 'string', 'max:1000'],
            ...$this->paymentRules($methods),
        ], [
            'name.regex' => __('The store name must contain letters.'),
            'city.regex' => __('The city must contain letters.'),
            ...$this->paymentMessages($methods),
        ])->validate();

        return DB::transaction(function () use ($store, $data, $methods): Store {
            $store->fill(Arr::except($data, ['payment_methods']));
            $store->map_url = $store->mapSearchUrl();
            $store->save();

            if (array_key_exists('payment_methods', $data)) {
                $this->savePaymentMethods($store, $methods, $data['payment_methods']);
            }

            return $store;
        });
    }

    /**
     * @param  Collection<string, PaymentMethod>  $methods
     * @param  array<string, array<string, mixed>>  $input
     */
    private function savePaymentMethods(Store $store, $methods, array $input): void
    {
        $store->load('paymentMethods');
        $errors = [];

        foreach ($methods as $gateway => $method) {
            if (! array_key_exists($gateway, $input)) {
                continue;
            }

            $saved = $store->paymentLink($method)?->credentials ?? [];
            $typed = Arr::only(array_filter($input[$gateway], 'filled'), array_keys($method->gateway->credentialFields()));
            $credentials = $typed + $saved;
            $isEnabled = (bool) ($input[$gateway]['is_enabled'] ?? false);

            if ($isEnabled) {
                foreach ($method->gateway->credentialFields() as $key => $field) {
                    if (blank($credentials[$key] ?? null)) {
                        $errors["payment_methods.{$gateway}.{$key}"] = __('Enter this key to turn on :method.', ['method' => $method->name]);
                    }
                }
            }

            if ($errors !== []) {
                continue;
            }

            $store->paymentMethods()->syncWithoutDetaching([
                $method->id => ['is_enabled' => $isEnabled, 'credentials' => $credentials === [] ? null : $credentials],
            ]);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $store->unsetRelation('paymentMethods');
    }

    /**
     * @param  Collection<string, PaymentMethod>  $methods
     * @return array<string, list<string>>
     */
    private function paymentRules($methods): array
    {
        $rules = [];

        foreach ($methods as $gateway => $method) {
            $rules["payment_methods.{$gateway}.is_enabled"] = ['nullable', 'boolean'];

            foreach ($method->gateway->credentialFields() as $key => $field) {
                $rules["payment_methods.{$gateway}.{$key}"] = ['nullable', 'string', 'max:255', 'regex:'.$field['pattern']];
            }
        }

        return $rules;
    }

    /**
     * @param  Collection<string, PaymentMethod>  $methods
     * @return array<string, string>
     */
    private function paymentMessages($methods): array
    {
        $messages = [];

        foreach ($methods as $gateway => $method) {
            foreach ($method->gateway->credentialFields() as $key => $field) {
                $messages["payment_methods.{$gateway}.{$key}.regex"] = $field['message'];
            }
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        foreach (['name', 'address', 'city'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = Text::name($data[$field]);
            }
        }

        foreach (self::LOCALIZED_FIELDS as $field) {
            foreach (Locale::cases() as $locale) {
                $key = "{$field}_{$locale->value}";

                if (array_key_exists($key, $data)) {
                    $data[$key] = filled($data[$key]) ? trim($data[$key]) : null;
                }
            }
        }

        foreach ($data['payment_methods'] ?? [] as $gateway => $values) {
            foreach ((array) $values as $key => $value) {
                if (is_string($value)) {
                    $data['payment_methods'][$gateway][$key] = filled($value) ? trim($value) : null;
                }
            }
        }

        if (($data['province'] ?? null) instanceof Province) {
            $data['province'] = $data['province']->value;
        }

        if (array_key_exists('contact_email', $data)) {
            $data['contact_email'] = Text::email($data['contact_email']);
        }

        return $data;
    }
}
