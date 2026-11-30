<?php

namespace App\Actions\Storefront;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Payments\PaymentConnectors;
use Illuminate\Support\Facades\URL;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Opens the store's hosted checkout for a pending order and records the
 * payment attempt. Returns the URL to send the buyer to.
 */
class StartCheckout
{
    use AsAction;

    public function __construct(private PaymentConnectors $connectors) {}

    public function handle(Order $order): string
    {
        $connector = $this->connectors->forStore($order->campaign->store);

        $session = $connector->createCheckout(
            $order,
            successUrl: self::confirmationUrl($order).'&session_id={CHECKOUT_SESSION_ID}',
            cancelUrl: route('storefront.checkout', ['campaignSlug' => $order->campaign->slug]),
        );

        $order->payments()->create([
            'connector' => $connector->name(),
            'external_id' => $session->id,
            'status' => PaymentStatus::Pending,
            'amount_cents' => $order->total_cents,
            'responses' => [['source' => 'create', 'at' => now()->toIso8601String(), 'data' => $session->raw]],
        ]);

        return $session->url;
    }

    /** The buyer's own link to their order page: signed, since order ids are guessable. */
    public static function confirmationUrl(Order $order): string
    {
        return URL::signedRoute('storefront.confirmation', ['campaignSlug' => $order->campaign->slug, 'order' => $order->id]);
    }
}
