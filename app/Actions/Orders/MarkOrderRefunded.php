<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records that a paid order was refunded. Nothing is sent to Stripe: the
 * store refunds the buyer itself, and this only takes the order out of
 * the school's sales, the payouts and the production list.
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

        $order->update(['status' => OrderStatus::Refunded, 'refunded_at' => now()]);
        $order->campaign->syncCompletion();

        return $order;
    }
}
