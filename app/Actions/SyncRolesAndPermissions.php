<?php

namespace App\Actions;

use App\Enums\Permission;
use App\Enums\Role;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: creates the roles and permissions defined in the enums,
 * deletes permissions no longer in the enum, and gives each role exactly
 * its permissions.
 */
class SyncRolesAndPermissions
{
    use AsAction;

    public function handle(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        PermissionModel::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', array_column(Permission::cases(), 'value'))
            ->get()
            ->each->delete();

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web')
                ->syncPermissions(array_column(Permission::for($role), 'value'));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
