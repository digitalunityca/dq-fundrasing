<?php

namespace App\Actions\Storefront;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Payments\PaymentConnectors;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Opens the store's payment for a pending order and records the attempt.
 * The returned payment carries what the storefront's payment form needs.
 *
 * @return array{payment: Payment, client_secret: string, publishable_key: string}
 */
class StartPayment
{
    use AsAction;

    public function __construct(private PaymentConnectors $connectors) {}

    /** @return array{payment: Payment, client_secret: string, publishable_key: string} */
    public function handle(Order $order): array
    {
        $connector = $this->connectors->forStore($order->campaign->store);
        $providerPayment = $connector->createPayment($order);

        $payment = $order->payments()->create([
            'connector' => $connector->name(),
            'external_id' => $providerPayment->id,
            'status' => PaymentStatus::Pending,
            'amount_cents' => $order->total_cents,
            'responses' => [['source' => 'create', 'at' => now()->toIso8601String(), 'data' => self::withoutSecret($providerPayment->raw)]],
        ]);
        $payment->recordEvent(PaymentEvent::SOURCE_CREATE, $providerPayment->raw);

        return [
            'payment' => $payment,
            'client_secret' => (string) $providerPayment->clientSecret,
            'publishable_key' => $connector->publishableKey(),
        ];
    }

    /**
     * The client secret lets anyone holding it pay this intent: it goes to
     * the buyer's browser, never into the stored responses.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function withoutSecret(array $raw): array
    {
        unset($raw['client_secret']);

        return $raw;
    }
}
