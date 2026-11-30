<?php

use App\Actions\SyncRolesAndPermissions;
use App\Actions\Users\AssignRoleAndStores;
use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
});

it('links a manager to several stores', function () {
    $user = User::factory()->create();
    $stores = Store::factory()->count(2)->create();

    AssignRoleAndStores::run($user, Role::Manager, $stores->modelKeys());

    expect($user->role())->toBe(Role::Manager)
        ->and($user->stores->modelKeys())->toEqualCanonicalizing($stores->modelKeys());
});

it('refuses a manager without a store', function () {
    AssignRoleAndStores::run(User::factory()->create(), Role::Manager, []);
})->throws(ValidationException::class);

it('refuses store staff linked to more or fewer than one store', function (int $storeCount) {
    $stores = Store::factory()->count($storeCount)->create();

    AssignRoleAndStores::run(User::factory()->create(), Role::StoreStaff, $stores->modelKeys());
})->with([0, 2])->throws(ValidationException::class);

it('unlinks every store when a user becomes Super Admin', function () {
    $user = User::factory()->create();
    AssignRoleAndStores::run($user, Role::Manager, [Store::factory()->create()->id]);

    AssignRoleAndStores::run($user, Role::SuperAdmin, [Store::factory()->create()->id]);

    expect($user->role())->toBe(Role::SuperAdmin)
        ->and($user->stores)->toBeEmpty();
});

it('replaces the previous role so each user keeps one', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create();
    AssignRoleAndStores::run($user, Role::Manager, [$store->id]);

    AssignRoleAndStores::run($user, Role::StoreStaff, [$store->id]);

    expect($user->getRoleNames()->all())->toBe([Role::StoreStaff->value]);
});
