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
});

it('refuses a manager', function () {
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $store = Store::factory()->create();
    $manager->stores()->attach($store);

    SaveStore::run($manager, ['phone' => '450-555-0000'] + $store->only(['name', 'address', 'city', 'postal_code', 'contact_email', 'opening_hours_fr']) + ['province' => 'QC'], $store);
})->throws(AuthorizationException::class);

it('keeps the Stripe keys to Super Admins even when a role is given "manage stores"', function () {
    RoleModel::findByName(Role::Manager->value)->givePermissionTo(Permission::ManageStores->value);
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $store = Store::factory()->create();
    $manager->stores()->attach($store);

    $data = $store->only(['name', 'address', 'city', 'postal_code', 'contact_email', 'phone', 'opening_hours_fr']) + ['province' => 'QC'];

    expect(SaveStore::run($manager, ['phone' => '450-555-0000'] + $data, $store)->phone)->toBe('450-555-0000');

    SaveStore::run($manager, $data + ['stripe_secret_key' => 'sk_live_abcdefghij1234'], $store);
})->throws(AuthorizationException::class);
