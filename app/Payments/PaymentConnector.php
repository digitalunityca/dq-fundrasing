<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * A payment provider a store takes online payments with, on the
 * storefront itself. Stripe is the first; another provider is a new
 * class, not a rewrite.
 */
interface PaymentConnector
{
    /** The connector name stored on payments, e.g. "stripe". */
    public function name(): string;

    /** The public key the storefront's payment form is loaded with. */
    public function publishableKey(): string;

    /** Opens a payment for the order's total; the buyer completes it on the storefront. */
    public function createPayment(Order $order): ProviderPayment;

    /** Asks the provider for the payment's current state (never trust the browser). */
    public function retrievePayment(string $id): ProviderPayment;

    /**
     * Verifies a webhook and returns the payment it is about, or null for
     * events that don't concern a payment.
     *
     * @throws InvalidWebhook when the signature doesn't check out
     */
    public function paymentFromWebhook(Request $request): ?ProviderPayment;
}
