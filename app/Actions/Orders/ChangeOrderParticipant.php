<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Credits an order to another participant of its campaign, or to the
 * organization in general (null), e.g. when the buyer picked the wrong
 * name. Items, amounts and status stay as they are.
 */
class ChangeOrderParticipant
{
    use AsAction;

    public function handle(User $actor, Order $order, ?int $participantId): Order
    {
        if (! $actor->can('changeParticipant', $order)) {
            throw new AuthorizationException(__('This order belongs to a store you do not manage.'));
        }

        if ($participantId !== null && ! $order->campaign->participants()->whereKey($participantId)->exists()) {
            throw ValidationException::withMessages(['participant_id' => __('Choose a participant of this campaign.')]);
        }

        $order->update(['participant_id' => $participantId]);

        return $order;
    }
}
