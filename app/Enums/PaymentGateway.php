<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The payment connectors the code knows how to talk to. Each row of the
 * payment_methods table points to one of them; the credentials a store
 * enters for it follow the shape given here.
 */
enum PaymentGateway: string implements HasLabel
{
    case Stripe = 'stripe';

    public function getLabel(): string
    {
        return match ($this) {
            self::Stripe => 'Stripe',
        };
    }

    /**
     * The keys a store enters for this gateway, keyed by credential name.
     *
     * @return array<string, array{label: string, placeholder: string, pattern: string, message: string, required: bool, secret: bool, help?: string}>
     */
    public function credentialFields(): array
    {
        return match ($this) {
            self::Stripe => [
                'publishable_key' => [
                    'label' => __('Publishable key'),
                    'placeholder' => 'pk_live_…',
                    'pattern' => '/^pk_(test|live)_[A-Za-z0-9]{10,}$/',
                    'message' => __('A Stripe publishable key starts with pk_test_ or pk_live_.'),
                    'required' => true,
                    'secret' => false,
                ],
                'secret_key' => [
                    'label' => __('Secret key'),
                    'placeholder' => 'sk_live_…',
                    'pattern' => '/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/',
                    'message' => __('A Stripe secret key starts with sk_test_, sk_live_, rk_test_ or rk_live_.'),
                    'required' => true,
                    'secret' => true,
                ],
                'webhook_secret' => [
                    'label' => __('Webhook signing secret'),
                    'placeholder' => 'whsec_…',
                    'pattern' => '/^whsec_[A-Za-z0-9]{10,}$/',
                    'message' => __('A Stripe webhook secret starts with whsec_.'),
                    'required' => false,
                    'secret' => true,
                    'help' => __('Optional for now. Found in Stripe > Developers > Webhooks once the endpoint is created.'),
                ],
            ],
        };
    }

    /** @return list<string> */
    public function requiredCredentials(): array
    {
        return array_keys(array_filter($this->credentialFields(), fn (array $field): bool => $field['required']));
    }

    /**
     * A problem with keys that are each valid but don't belong together,
     * keyed by credential name, or null when they fit.
     *
     * @param  array<string, ?string>  $credentials
     * @return array<string, string>|null
     */
    public function credentialMismatch(array $credentials): ?array
    {
        return match ($this) {
            self::Stripe => $this->stripeModeMismatch($credentials),
        };
    }

    /** @param  array<string, ?string>  $credentials */
    private function stripeModeMismatch(array $credentials): ?array
    {
        preg_match('/^pk_(test|live)_/', (string) ($credentials['publishable_key'] ?? ''), $publishable);
        preg_match('/^(?:sk|rk)_(test|live)_/', (string) ($credentials['secret_key'] ?? ''), $secret);

        if (isset($publishable[1], $secret[1]) && $publishable[1] !== $secret[1]) {
            return ['secret_key' => __('The publishable and secret keys must both be test keys or both be live keys.')];
        }

        return null;
    }
}
