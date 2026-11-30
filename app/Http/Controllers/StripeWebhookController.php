<?php

namespace App\Http\Controllers;

use App\Actions\Storefront\ConfirmPayment;
use App\Models\Payment;
use App\Models\Store;
use App\Payments\InvalidWebhook;
use App\Payments\PaymentConnectors;
use App\Payments\PaymentUnavailable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Stripe webhook of one store, verified with that store's signing secret.
 * A paid checkout.session marks its order paid; anything else is acknowledged.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, Store $store, PaymentConnectors $connectors): Response
    {
        try {
            $session = $connectors->forStore($store)->checkoutFromWebhook($request);
        } catch (InvalidWebhook|PaymentUnavailable $exception) {
            report($exception);

            return response('Invalid webhook.', 400);
        }

        if ($session === null) {
            return response('Ignored.');
        }

        $payment = Payment::query()
            ->where('external_id', $session->id)
            ->whereHas('order.campaign', fn ($campaign) => $campaign->where('store_id', $store->id))
            ->first();

        if ($payment === null) {
            return response('Unknown checkout.');
        }

        ConfirmPayment::run($payment, $session, 'webhook');

        return response('OK');
    }
}
