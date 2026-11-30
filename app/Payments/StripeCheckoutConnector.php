<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Stripe Checkout through Stripe's REST API, with the store's own keys,
 * so the money goes straight to that store's Stripe account.
 */
class StripeCheckoutConnector implements PaymentConnector
{
    public const string API = 'https://api.stripe.com/v1';

    /** Seconds a webhook signature stays valid, as in Stripe's own libraries. */
    public const int SIGNATURE_TOLERANCE = 300;

    public function __construct(private string $secretKey, private ?string $webhookSecret = null) {}

    public function name(): string
    {
        return 'stripe';
    }

    public function createCheckout(Order $order, string $successUrl, string $cancelUrl): CheckoutSession
    {
        $order->loadMissing(['items.design', 'items.size', 'items.flavour', 'campaign.school']);

        $response = $this->client()
            ->withHeaders(['Idempotency-Key' => "order-{$order->id}-checkout"])
            ->post('/checkout/sessions', [
                'mode' => 'payment',
                'locale' => $order->locale,
                'customer_email' => $order->buyer_email,
                'client_reference_id' => (string) $order->id,
                'metadata' => ['order_id' => $order->id, 'order_number' => $order->number],
                'payment_intent_data' => [
                    'description' => "{$order->number} · {$order->campaign->school->name}",
                    'metadata' => ['order_id' => $order->id, 'order_number' => $order->number],
                ],
                'line_items' => $order->items->map(fn (OrderItem $item): array => [
                    'quantity' => $item->quantity,
                    'price_data' => [
                        'currency' => strtolower((string) config('platform.currency')),
                        'unit_amount' => $item->unit_price_cents,
                        'product_data' => ['name' => $item->description($order->locale)],
                    ],
                ])->all(),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);

        return $this->session($response);
    }

    public function retrieveCheckout(string $id): CheckoutSession
    {
        return $this->session($this->client()->get('/checkout/sessions/'.rawurlencode($id)));
    }

    public function checkoutFromWebhook(Request $request): ?CheckoutSession
    {
        $payload = $request->getContent();
        $this->verifySignature($payload, (string) $request->header('Stripe-Signature'));

        $event = json_decode($payload, true);
        $object = $event['data']['object'] ?? null;

        if (! is_array($object) || ($object['object'] ?? null) !== 'checkout.session') {
            return null;
        }

        return $this->toSession(['webhook_event' => $event['type'] ?? null] + $object);
    }

    private function verifySignature(string $payload, string $header): void
    {
        if (blank($this->webhookSecret)) {
            throw new InvalidWebhook('No webhook signing secret is saved for this store.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || abs(time() - $timestamp) > self::SIGNATURE_TOLERANCE) {
            throw new InvalidWebhook('Missing or expired webhook timestamp.');
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->webhookSecret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return;
            }
        }

        throw new InvalidWebhook('The webhook signature does not match.');
    }

    private function session(Response $response): CheckoutSession
    {
        if ($response->failed()) {
            throw new PaymentUnavailable('Stripe refused the request: '.($response->json('error.message') ?? $response->status()));
        }

        return $this->toSession($response->json());
    }

    /** @param  array<string, mixed>  $session */
    private function toSession(array $session): CheckoutSession
    {
        $paymentIntent = $session['payment_intent'] ?? null;

        return new CheckoutSession(
            id: $session['id'],
            url: $session['url'] ?? null,
            isPaid: ($session['payment_status'] ?? null) === 'paid',
            paymentReference: is_array($paymentIntent) ? ($paymentIntent['id'] ?? null) : $paymentIntent,
            raw: $session,
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::API)
            ->withToken($this->secretKey)
            ->asForm()
            ->acceptJson()
            ->timeout(20);
    }
}
