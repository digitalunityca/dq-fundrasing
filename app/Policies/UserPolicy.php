<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    public function view(User $user, User $model): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    public function update(User $user, User $model): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    /** Nobody can delete their own account, so the last Super Admin can't lock everyone out. */
    public function delete(User $user, User $model): bool
    {
        return $user->can(Permission::ManageUsers->value) && $user->isNot($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    public function restore(User $user, User $model): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageUsers->value);
    }

    /** Users are only ever soft-deleted. */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
