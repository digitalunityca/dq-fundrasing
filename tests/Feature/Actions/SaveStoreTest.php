<?php

use App\Actions\Stores\SaveStore;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->data = $this->store->only(['name', 'address', 'city', 'postal_code', 'contact_email', 'phone', 'opening_hours_fr', 'opening_hours_en']) + ['province' => 'QC'];
});

it('refuses a manager', function () {
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $manager->stores()->attach($this->store);

    SaveStore::run($manager, ['phone' => '450-555-0000'] + $this->data, $this->store);
})->throws(AuthorizationException::class);

it('keeps payment methods to Super Admins even when a role is given "manage stores"', function () {
    RoleModel::findByName(Role::Manager->value)->givePermissionTo(Permission::ManageStores->value);
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $manager->stores()->attach($this->store);

    expect(SaveStore::run($manager, ['phone' => '450-555-0000'] + $this->data, $this->store)->phone)->toBe('450-555-0000');

    SaveStore::run($manager, $this->data + ['payment_methods' => ['stripe' => ['is_enabled' => true]]], $this->store);
})->throws(AuthorizationException::class);

it('generates the map link from the name and address', function () {
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);

    $store = SaveStore::run($admin, ['address' => '600 boul. des Laurentides'] + $this->data, $this->store);

    expect($store->map_url)->toStartWith('https://www.google.com/maps/search/?api=1&query=')
        ->toContain(rawurlencode('600 boul. des Laurentides'));
});
