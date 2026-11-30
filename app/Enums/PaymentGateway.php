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
     * The secrets a store enters for this gateway, keyed by credential name.
     *
     * @return array<string, array{label: string, placeholder: string, pattern: string, message: string}>
     */
    public function credentialFields(): array
    {
        return match ($this) {
            self::Stripe => [
                'secret_key' => [
                    'label' => __('Secret key'),
                    'placeholder' => 'sk_live_…',
                    'pattern' => '/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/',
                    'message' => __('A Stripe secret key starts with sk_test_, sk_live_, rk_test_ or rk_live_.'),
                ],
                'webhook_secret' => [
                    'label' => __('Webhook signing secret'),
                    'placeholder' => 'whsec_…',
                    'pattern' => '/^whsec_[A-Za-z0-9]{10,}$/',
                    'message' => __('A Stripe webhook secret starts with whsec_.'),
                ],
            ],
        };
    }
}
