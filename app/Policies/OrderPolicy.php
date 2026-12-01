<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

/** Orders are created only by buyers on the storefront; staff view them within their own stores. */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewOrders->value);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->can(Permission::ViewOrders->value) && $this->isVisibleTo($user, $order);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /** Marked by hand once the store refunded the buyer in its own Stripe dashboard. */
    public function refund(User $user, Order $order): bool
    {
        return $user->can(Permission::RefundOrders->value) && $this->isVisibleTo($user, $order);
    }

    /** Which participant the sale is credited to; items and amounts never change. */
    public function changeParticipant(User $user, Order $order): bool
    {
        return $user->can(Permission::ManageOrders->value) && $this->isVisibleTo($user, $order);
    }

    private function isVisibleTo(User $user, Order $order): bool
    {
        return Order::query()->visibleTo($user)->whereKey($order->id)->exists();
    }
}
