<?php

namespace App\Actions\Stores;

use App\Enums\Locale;
use App\Enums\Permission;
use App\Enums\Province;
use App\Models\Store;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\PostalCode;
use App\Rules\UniqueStoreName;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a store. Only a Super Admin sets the Stripe keys;
 * a blank key keeps the one already saved.
 */
class SaveStore
{
    use AsAction;

    /** Text fields written in both languages, French required. */
    public const array LOCALIZED_FIELDS = ['opening_hours', 'pickup_instructions'];

    /**
     * @param  array{
     *     name: string, address: string, city: string, province: Province|string, postal_code: string,
     *     map_url?: ?string, contact_email: string, phone: string,
     *     opening_hours_fr: string, opening_hours_en?: ?string,
     *     pickup_instructions_fr?: ?string, pickup_instructions_en?: ?string,
     *     stripe_secret_key?: ?string, stripe_webhook_secret?: ?string,
     * }  $data
     */
    public function handle(User $actor, array $data, ?Store $store = null): Store
    {
        $store ??= new Store;

        if (! $actor->can(Permission::ManageStores->value) || ($store->exists && ! $actor->canAccessStore($store))) {
            throw new AuthorizationException(__('You are not allowed to manage this store.'));
        }

        $settingCredentials = filled($data['stripe_secret_key'] ?? null) || filled($data['stripe_webhook_secret'] ?? null);

        if ($settingCredentials && ! $actor->isSuperAdmin()) {
            throw new AuthorizationException(__('Only a Super Admin can change the Stripe keys.'));
        }

        $data = $this->clean($data);

        Validator::make($data, [
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u', new UniqueStoreName($store)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255', 'regex:/\pL/u'],
            'province' => ['required', Rule::enum(Province::class)],
            'postal_code' => ['required', 'string', new PostalCode],
            'map_url' => ['nullable', 'string', 'max:255', 'url:https'],
            'contact_email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', new PhoneNumber],
            'opening_hours_fr' => ['required', 'string', 'max:1000'],
            'opening_hours_en' => ['nullable', 'string', 'max:1000'],
            'pickup_instructions_fr' => ['nullable', 'string', 'max:1000'],
            'pickup_instructions_en' => ['nullable', 'string', 'max:1000'],
            'stripe_secret_key' => ['nullable', 'string', 'max:255', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255', 'regex:/^whsec_[A-Za-z0-9]{10,}$/'],
        ], [
            'name.regex' => __('The store name must contain letters.'),
            'city.regex' => __('The city must contain letters.'),
            'stripe_secret_key.regex' => __('A Stripe secret key starts with sk_test_, sk_live_, rk_test_ or rk_live_.'),
            'stripe_webhook_secret.regex' => __('A Stripe webhook secret starts with whsec_.'),
        ])->validate();

        if ($settingCredentials) {
            $store->payment_credentials = array_filter([
                'secret_key' => $data['stripe_secret_key'] ?? null,
                'webhook_secret' => $data['stripe_webhook_secret'] ?? null,
            ]) + ($store->payment_credentials ?? []);
        }

        $store->fill(Arr::except($data, ['stripe_secret_key', 'stripe_webhook_secret', 'payment_credentials', 'payment_connector']))->save();

        return $store;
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

        foreach (['map_url', 'stripe_secret_key', 'stripe_webhook_secret'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = filled($data[$field]) ? trim($data[$field]) : null;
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

        if (($data['province'] ?? null) instanceof Province) {
            $data['province'] = $data['province']->value;
        }

        if (array_key_exists('contact_email', $data)) {
            $data['contact_email'] = Text::email($data['contact_email']);
        }

        return $data;
    }
}
