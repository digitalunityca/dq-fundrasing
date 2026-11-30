<?php

namespace App\Actions;

use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\Permission\Models\Role;

/**
 * Sets which admin sections a role can use. The Super Admin role always
 * keeps every permission so nobody can lock the platform out of itself.
 */
class UpdateRolePermissions
{
    use AsAction;

    /** @param  list<Permission>  $permissions */
    public function handle(Role $role, array $permissions): Role
    {
        if ($role->name === RoleEnum::SuperAdmin->value) {
            throw new AuthorizationException(__('The Super Admin role always keeps every permission.'));
        }

        return $role->syncPermissions(array_column($permissions, 'value'));
    }
}
