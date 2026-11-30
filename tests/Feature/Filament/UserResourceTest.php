<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('is only open to users who manage users', function (Role $role, int $status) {
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->get(route('filament.admin.resources.users.index'))
        ->assertStatus($status);
})->with([
    'Super Admin' => [Role::SuperAdmin, 200],
    'Manager' => [Role::Manager, 403],
    'Store staff' => [Role::StoreStaff, 403],
]);

it('lists users', function () {
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $this->actingAs($this->admin);

    Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$this->admin, $manager]);
});

it('creates a manager for several stores', function () {
    $stores = Store::factory()->count(2)->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Marie Tremblay',
            'email' => 'marie@example.com',
            'locale' => Locale::French->value,
            'password' => 'secret-password',
            'role' => Role::Manager->value,
            'stores' => $stores->modelKeys(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'marie@example.com');
    expect($user->role())->toBe(Role::Manager)
        ->and($user->stores->modelKeys())->toEqualCanonicalizing($stores->modelKeys())
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
});

it('shows the store rule as a form error', function () {
    $stores = Store::factory()->count(2)->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Counter',
            'email' => 'counter@example.com',
            'locale' => Locale::French->value,
            'password' => 'secret-password',
            'role' => Role::StoreStaff->value,
            'stores' => $stores->modelKeys(),
        ])
        ->call('create')
        ->assertHasFormErrors(['stores']);

    expect(User::where('email', 'counter@example.com')->exists())->toBeFalse();
});

it('updates role and stores and keeps the password when left blank', function () {
    $store = Store::factory()->create();
    $user = User::factory()->create()->assignRole(Role::Manager);
    $user->stores()->attach($store);
    $passwordHash = $user->password;
    $this->actingAs($this->admin);

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->assertSchemaStateSet(['role' => Role::Manager, 'stores' => [$store->id]])
        ->fillForm(['role' => Role::StoreStaff->value, 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();
    expect($user->role())->toBe(Role::StoreStaff)
        ->and($user->password)->toBe($passwordHash);
});

it('soft deletes users but never the signed-in one', function () {
    $user = User::factory()->create()->assignRole(Role::Manager);
    $this->actingAs($this->admin);

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->callAction(DeleteAction::class);
    expect($user->fresh()->trashed())->toBeTrue();

    Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);
});
