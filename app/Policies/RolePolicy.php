<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Roles are defined in code: they can be viewed and their permissions
 * edited, but never created or deleted from the admin.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageRoles->value);
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can(Permission::ManageRoles->value);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can(Permission::ManageRoles->value) && $role->name !== RoleEnum::SuperAdmin->value;
    }

    public function delete(User $user, Role $role): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
