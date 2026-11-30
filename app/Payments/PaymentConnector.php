<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * A payment provider a store takes online payments with. Stripe Checkout
 * is the first; another provider is a new class, not a rewrite.
 */
interface PaymentConnector
{
    /** The connector name stored on payments, e.g. "stripe". */
    public function name(): string;

    /** Opens a hosted checkout for the order; the buyer is sent to its url. */
    public function createCheckout(Order $order, string $successUrl, string $cancelUrl): CheckoutSession;

    /** Asks the provider for the checkout's current state (never trust the return redirect). */
    public function retrieveCheckout(string $id): CheckoutSession;

    /**
     * Verifies a webhook and returns the checkout it is about, or null for
     * events that don't concern a checkout.
     *
     * @throws InvalidWebhook when the signature doesn't check out
     */
    public function checkoutFromWebhook(Request $request): ?CheckoutSession;
}
