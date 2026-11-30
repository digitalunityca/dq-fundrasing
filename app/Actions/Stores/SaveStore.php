<?php

namespace App\Actions\Stores;

use App\Enums\Locale;
use App\Enums\Permission;
use App\Enums\Province;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\User;
use App\Rules\CanadianPhoneNumber;
use App\Rules\ExistingEmailDomain;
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
 * Creates or updates a store and, for a Super Admin, the one payment
 * method it accepts (required when given): 'payment_method' => 'stripe' and
 * 'payment_credentials' => ['stripe' => ['secret_key' => …, 'webhook_secret' => …]].
 * A blank credential keeps the one already saved for that method.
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
     *     payment_method?: ?string,
     *     payment_credentials?: array<string, array<string, ?string>>,
     * }  $data
     */
    public function handle(User $actor, array $data, ?Store $store = null): Store
    {
        $store ??= new Store;

        if (! $actor->can(Permission::ManageStores->value) || ($store->exists && ! $actor->canAccessStore($store))) {
            throw new AuthorizationException(__('You are not allowed to manage this store.'));
        }

        $settingPayment = array_key_exists('payment_method', $data);

        if ($settingPayment && ! $actor->isSuperAdmin()) {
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
            'contact_email' => ['required', 'string', 'email', 'max:255', new ExistingEmailDomain],
            'phone' => ['required', 'string', 'max:30', new CanadianPhoneNumber],
            'opening_hours_fr' => ['required', 'string', 'max:1000'],
            'opening_hours_en' => ['required', 'string', 'max:1000'],
            'pickup_instructions_fr' => ['nullable', 'required_with:pickup_instructions_en', 'string', 'max:1000'],
            'pickup_instructions_en' => ['nullable', 'required_with:pickup_instructions_fr', 'string', 'max:1000'],
            ...($settingPayment ? $this->paymentRules($methods) : []),
        ], [
            'name.regex' => __('The store name must contain letters.'),
            'city.regex' => __('The city must contain letters.'),
            ...$this->paymentMessages($methods),
        ])->validate();

        return DB::transaction(function () use ($store, $data, $methods, $settingPayment): Store {
            $store->fill(Arr::except($data, ['payment_method', 'payment_credentials']));
            $store->map_url = $store->mapSearchUrl();
            $store->save();

            if ($settingPayment) {
                $this->savePaymentMethod($store, $methods, $data['payment_method'], $data['payment_credentials'] ?? []);
            }

            return $store;
        });
    }

    /**
     * Turns the chosen method on with its credentials and every other one off.
     *
     * @param  Collection<string, PaymentMethod>  $methods
     * @param  array<string, array<string, ?string>>  $credentialsByGateway
     */
    private function savePaymentMethod(Store $store, Collection $methods, string $chosen, array $credentialsByGateway): void
    {
        $store->load('paymentMethods');

        foreach ($methods as $gateway => $method) {
            $link = $store->paymentLink($method);

            if ($gateway !== $chosen) {
                if ($link?->is_enabled) {
                    $store->paymentMethods()->updateExistingPivot($method->id, ['is_enabled' => false]);
                }

                continue;
            }

            $fields = array_keys($method->gateway->credentialFields());
            $typed = Arr::only(array_filter($credentialsByGateway[$gateway] ?? [], 'filled'), $fields);
            $credentials = $typed + ($link?->credentials ?? []);

            $errors = collect($method->gateway->requiredCredentials())
                ->filter(fn (string $key): bool => blank($credentials[$key] ?? null))
                ->mapWithKeys(fn (string $key): array => [$key => __('Enter this key to turn on :method.', ['method' => $method->name])])
                ->all() ?: ($method->gateway->credentialMismatch($credentials) ?? []);

            if ($errors !== []) {
                throw ValidationException::withMessages(collect($errors)
                    ->mapWithKeys(fn (string $message, string $key): array => ["payment_credentials.{$gateway}.{$key}" => $message])
                    ->all());
            }

            $store->paymentMethods()->syncWithoutDetaching([
                $method->id => ['is_enabled' => true, 'credentials' => $credentials],
            ]);
        }

        $store->unsetRelation('paymentMethods');
    }

    /**
     * @param  Collection<string, PaymentMethod>  $methods
     * @return array<string, list<string>>
     */
    private function paymentRules($methods): array
    {
        $rules = ['payment_method' => ['required', 'string', Rule::in($methods->keys()->all())]];

        foreach ($methods as $gateway => $method) {
            foreach ($method->gateway->credentialFields() as $key => $field) {
                $rules["payment_credentials.{$gateway}.{$key}"] = ['nullable', 'string', 'max:255', 'regex:'.$field['pattern']];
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
                $messages["payment_credentials.{$gateway}.{$key}.regex"] = $field['message'];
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

        if (array_key_exists('payment_method', $data)) {
            $data['payment_method'] = filled($data['payment_method']) ? $data['payment_method'] : null;
        }

        foreach ($data['payment_credentials'] ?? [] as $gateway => $values) {
            foreach ((array) $values as $key => $value) {
                if (is_string($value)) {
                    $data['payment_credentials'][$gateway][$key] = filled($value) ? trim($value) : null;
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
