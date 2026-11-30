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
 * A succeeded payment_intent marks its order paid; anything else is acknowledged.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, Store $store, PaymentConnectors $connectors): Response
    {
        try {
            $providerPayment = $connectors->forStore($store)->paymentFromWebhook($request);
        } catch (InvalidWebhook|PaymentUnavailable $exception) {
            report($exception);

            return response('Invalid webhook.', 400);
        }

        if ($providerPayment === null) {
            return response('Ignored.');
        }

        $payment = Payment::query()
            ->where('external_id', $providerPayment->id)
            ->whereHas('order.campaign', fn ($campaign) => $campaign->where('store_id', $store->id))
            ->first();

        if ($payment === null) {
            return response('Unknown payment.');
        }

        ConfirmPayment::run($payment, $providerPayment, 'webhook');

        return response('OK');
    }
}
