<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * "Manage stores" (Super Admin) creates and edits stores; "View stores"
 * (Manager) only reads the stores a user is assigned to.
 */
class StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([Permission::ManageStores->value, Permission::ViewStores->value]);
    }

    public function view(User $user, Store $store): bool
    {
        return $this->viewAny($user) && $user->canAccessStore($store);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageStores->value);
    }

    public function update(User $user, Store $store): bool
    {
        return $this->managesStore($user, $store);
    }

    /** A store with campaigns stays, so their orders and payouts keep their store. */
    public function delete(User $user, Store $store): Response
    {
        if (! $this->managesStore($user, $store)) {
            return Response::deny();
        }

        return $store->campaigns()->withTrashed()->exists()
            ? Response::deny(__('This store has campaigns and cannot be deleted.'))
            : Response::allow();
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageStores->value);
    }

    public function restore(User $user, Store $store): bool
    {
        return $this->managesStore($user, $store);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageStores->value);
    }

    /** Stores are only ever soft-deleted: orders and payouts point to them. */
    public function forceDelete(User $user, Store $store): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function managesStore(User $user, Store $store): bool
    {
        return $user->can(Permission::ManageStores->value) && $user->canAccessStore($store);
    }
}
