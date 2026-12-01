<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Stripe PaymentIntents through Stripe's REST API, with the store's own
 * keys, so the money goes straight to that store's Stripe account. The
 * buyer pays in the Payment Element on the storefront.
 */
class StripeConnector implements PaymentConnector
{
    public const string API = 'https://api.stripe.com/v1';

    /** Seconds a webhook signature stays valid, as in Stripe's own libraries. */
    public const int SIGNATURE_TOLERANCE = 300;

    public function __construct(
        private string $secretKey,
        private string $publishableKey,
        private ?string $webhookSecret = null,
    ) {}

    public function name(): string
    {
        return 'stripe';
    }

    public function publishableKey(): string
    {
        return $this->publishableKey;
    }

    public function createPayment(Order $order): ProviderPayment
    {
        $order->loadMissing('campaign.organization');

        $response = $this->client()
            ->withHeaders(['Idempotency-Key' => "order-{$order->id}-payment"])
            ->post('/payment_intents', [
                'amount' => $order->total_cents,
                'currency' => strtolower((string) config('platform.currency')),
                'automatic_payment_methods' => ['enabled' => 'true'],
                'description' => "{$order->number} · {$order->campaign->organization->name}",
                'metadata' => ['order_id' => $order->id, 'order_number' => $order->number],
            ]);

        return $this->payment($response);
    }

    public function retrievePayment(string $id): ProviderPayment
    {
        // The charge and payment method carry the card, 3D Secure and risk details shown on the order.
        return $this->payment($this->client()->get('/payment_intents/'.rawurlencode($id), ['expand' => ['latest_charge', 'payment_method']]));
    }

    public function paymentFromWebhook(Request $request): ?ProviderPayment
    {
        $payload = $request->getContent();
        $this->verifySignature($payload, (string) $request->header('Stripe-Signature'));

        $event = json_decode($payload, true);
        $object = $event['data']['object'] ?? null;

        if (! is_array($object) || ($object['object'] ?? null) !== 'payment_intent') {
            return null;
        }

        return $this->toPayment(['webhook_event' => $event['type'] ?? null, 'webhook_event_id' => $event['id'] ?? null] + $object);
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

    private function payment(Response $response): ProviderPayment
    {
        if ($response->failed()) {
            throw new PaymentUnavailable('Stripe refused the request: '.($response->json('error.message') ?? $response->status()));
        }

        return $this->toPayment($response->json());
    }

    /** @param  array<string, mixed>  $intent */
    private function toPayment(array $intent): ProviderPayment
    {
        return new ProviderPayment(
            id: $intent['id'],
            clientSecret: $intent['client_secret'] ?? null,
            isPaid: ($intent['status'] ?? null) === 'succeeded',
            raw: $intent,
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
