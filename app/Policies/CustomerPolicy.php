<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Customer;
use App\Models\User;

/** Customers come from storefront orders; staff see the ones who ordered in their own stores. */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewOrders->value);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can(Permission::ViewOrders->value)
            && Customer::query()->withTrashed()->visibleTo($user)->whereKey($customer->id)->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Customer $customer): bool
    {
        return false;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
