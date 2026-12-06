<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;

it('creates the three roles with their permissions', function () {
    SyncRolesAndPermissions::run();

    expect(RoleModel::pluck('name')->sort()->values()->all())
        ->toBe(['manager', 'store_staff', 'super_admin']);

    expect(RoleModel::findByName(Role::SuperAdmin->value)->permissions)->toHaveCount(count(Permission::cases()));
});

it('deletes permissions that are no longer defined', function () {
    PermissionModel::findOrCreate('manage store prices', 'web');
    PermissionModel::findOrCreate('manage taxes', 'web');

    SyncRolesAndPermissions::run();

    expect(PermissionModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Permission::cases())->pluck('value')->sort()->values()->all());
});

it('is idempotent', function () {
    SyncRolesAndPermissions::run();
    SyncRolesAndPermissions::run();

    expect(RoleModel::count())->toBe(3);
});

it('limits store staff to searching orders and marking pickup', function () {
    SyncRolesAndPermissions::run();
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);

    expect($staff->can(Permission::ViewOrders->value))->toBeTrue()
        ->and($staff->can(Permission::MarkOrdersPickedUp->value))->toBeTrue()
        ->and($staff->can(Permission::RefundOrders->value))->toBeFalse()
        ->and($staff->can(Permission::ManageCampaigns->value))->toBeFalse()
        ->and($staff->can(Permission::ViewReports->value))->toBeFalse();
});

it('keeps catalogue, stores and users out of a manager\'s reach', function () {
    SyncRolesAndPermissions::run();
    $manager = User::factory()->create()->assignRole(Role::Manager);

    expect($manager->can(Permission::ManageCampaigns->value))->toBeTrue()
        ->and($manager->can(Permission::RefundOrders->value))->toBeTrue()
        ->and($manager->can(Permission::ManageCatalogue->value))->toBeFalse()
        ->and($manager->can(Permission::ManageStores->value))->toBeFalse()
        ->and($manager->can(Permission::ManageUsers->value))->toBeFalse();
});
