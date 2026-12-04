<?php

namespace App\Actions\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\NewOrderNotice;
use App\Mail\OrderConfirmation;
use App\Models\Payment;
use App\Payments\ProviderPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records what the provider says about a payment. The first report of a
 * paid payment, from the webhook or from the buyer's return, marks the
 * order paid and sends the buyer's confirmation and the store's notice;
 * later reports are only kept for reference.
 */
class ConfirmPayment
{
    use AsAction;

    public function handle(Payment $payment, ProviderPayment $providerPayment, string $source): Payment
    {
        $justPaid = DB::transaction(function () use ($payment, $providerPayment, $source): bool {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = $payment->order()->lockForUpdate()->firstOrFail();

            $payment->responses = [...($payment->responses ?? []), ['source' => $source, 'at' => now()->toIso8601String(), 'data' => StartPayment::withoutSecret($providerPayment->raw)]];

            $justPaid = $providerPayment->isPaid && $order->status === OrderStatus::PendingPayment;

            if ($providerPayment->isPaid) {
                $payment->status = PaymentStatus::Succeeded;
            } elseif ($payment->status === PaymentStatus::Pending && self::hasFailed($providerPayment)) {
                $payment->status = PaymentStatus::Failed;
            }

            $payment->save();
            $payment->recordEvent($source, $providerPayment->raw);

            if ($justPaid) {
                $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
            }

            return $justPaid;
        });

        $payment->refresh();

        if ($justPaid) {
            $order = $payment->order;
            Mail::to($order->customer->email)->locale($order->locale)->queue(new OrderConfirmation($order));

            if (filled($order->campaign->store->contact_email)) {
                Mail::to($order->campaign->store->contact_email)->locale('fr')->queue(new NewOrderNotice($order));
            }
        }

        return $payment;
    }

    /** A declined card or a cancelled intent: the buyer has to try again with a new payment. */
    private static function hasFailed(ProviderPayment $providerPayment): bool
    {
        return ($providerPayment->raw['webhook_event'] ?? null) === 'payment_intent.payment_failed'
            || ($providerPayment->raw['status'] ?? null) === 'canceled';
    }
}
