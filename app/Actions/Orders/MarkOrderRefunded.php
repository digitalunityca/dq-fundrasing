<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records that a paid order was refunded. Nothing is sent to Stripe: the
 * store refunds the buyer itself, and this only takes the order out of
 * the organization's sales, the payouts and the production list, and marks its
 * paid payment refunded in the order's transactions.
 */
class MarkOrderRefunded
{
    use AsAction;

    public function handle(User $actor, Order $order): Order
    {
        if (! $actor->can('refund', $order)) {
            throw new AuthorizationException(__('This order belongs to a store you do not manage.'));
        }

        if (! $order->isRefundable()) {
            throw ValidationException::withMessages(['status' => __('Only a paid order can be marked refunded.')]);
        }

        DB::transaction(function () use ($actor, $order): void {
            $order->update(['status' => OrderStatus::Refunded, 'refunded_at' => now()]);

            $order->payments()->where('status', PaymentStatus::Succeeded)->get()->each(function (Payment $payment) use ($actor): void {
                $payment->update(['status' => PaymentStatus::Refunded]);
                $payment->recordEvent(PaymentEvent::SOURCE_ADMIN, ['status' => PaymentStatus::Refunded->value, 'amount' => $payment->amount_cents], $actor);
            });
        });
        $order->campaign->syncCompletion();

        return $order;
    }
}
