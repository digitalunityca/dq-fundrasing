<?php

namespace App\Payments;

use App\Enums\PaymentGateway;
use App\Models\PaymentMethod;
use App\Models\Store;

/** Picks the connector of the store's one ready payment method, with that store's own keys. */
class PaymentConnectors
{
    public function forStore(Store $store): PaymentConnector
    {
        /** @var PaymentMethod|null $method */
        $method = $store->readyPaymentMethods()->first();

        if ($method === null) {
            throw new PaymentUnavailable("Store {$store->id} has no payment method ready.");
        }

        $credentials = (array) $method->pivot->credentials;

        return match ($method->gateway) {
            PaymentGateway::Stripe => new StripeConnector(
                secretKey: $credentials['secret_key'],
                publishableKey: $credentials['publishable_key'],
                webhookSecret: $credentials['webhook_secret'] ?? null,
            ),
        };
    }
}
