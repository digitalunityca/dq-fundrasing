<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Permission;
use App\Enums\Role;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('is only open to users who manage roles', function (Role $role, int $status) {
    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get(route('filament.admin.resources.roles.index'))
        ->assertStatus($status);
})->with([
    'Super Admin' => [Role::SuperAdmin, 200],
    'Manager' => [Role::Manager, 403],
]);

it('changes the permissions of a role', function () {
    $managerRole = RoleModel::findByName(Role::Manager->value);
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $this->actingAs($this->admin);

    Livewire::test(EditRole::class, ['record' => $managerRole->getRouteKey()])
        ->fillForm(['permissions' => [Permission::ManageOrganizations->value, Permission::ViewOrders->value]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($manager->fresh()->can(Permission::ManageOrganizations->value))->toBeTrue()
        ->and($manager->fresh()->can(Permission::RefundOrders->value))->toBeFalse();
});

it('never lets the Super Admin role be edited', function () {
    $this->actingAs($this->admin)
        ->get(route('filament.admin.resources.roles.edit', RoleModel::findByName(Role::SuperAdmin->value)))
        ->assertForbidden();
});
