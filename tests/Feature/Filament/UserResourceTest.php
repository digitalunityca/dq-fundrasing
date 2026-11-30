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
            'password' => 'Sucre-Glace-2026!',
            'role' => Role::Manager->value,
            'stores' => $stores->modelKeys(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'marie@example.com');
    expect($user->role())->toBe(Role::Manager)
        ->and($user->stores->modelKeys())->toEqualCanonicalizing($stores->modelKeys())
        ->and(Hash::check('Sucre-Glace-2026!', $user->password))->toBeTrue();
});

it('shows the store rule as a form error', function () {
    $stores = Store::factory()->count(2)->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Counter',
            'email' => 'counter@example.com',
            'locale' => Locale::French->value,
            'password' => 'Sucre-Glace-2026!',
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
        ->assertSchemaStateSet(['role' => Role::Manager->value, 'stores' => [$store->id]])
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

it('refuses an email already used, whatever its case', function () {
    User::factory()->create(['email' => 'marie@example.com']);
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Marie Tremblay',
            'email' => 'Marie@Example.com',
            'locale' => Locale::French->value,
            'password' => 'Sucre-Glace-2026!',
            'role' => Role::SuperAdmin->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['email']);
});

it('accepts accented names and stores the email in lowercase', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => '  Marie-Ève   Côté ',
            'email' => ' Marie-Eve.Cote@Example.com ',
            'locale' => Locale::French->value,
            'password' => 'Sucre-Glace-2026!',
            'role' => Role::SuperAdmin->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::firstWhere('name', 'Marie-Ève Côté')->email)->toBe('marie-eve.cote@example.com');
});

it('refuses a name with digits or symbols', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'R2-D2', 'email' => 'r2@example.com', 'locale' => Locale::French->value, 'password' => 'Sucre-Glace-2026!', 'role' => Role::SuperAdmin->value])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

it('refuses a password that breaks the password rule', function (string $password) {
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Marie Tremblay', 'email' => 'marie@example.com', 'locale' => Locale::French->value, 'password' => $password, 'role' => Role::SuperAdmin->value])
        ->call('create')
        ->assertHasFormErrors(['password']);
})->with([
    'too short' => ['Court-1!'],
    'no capital' => ['sucre-glace-2026!'],
    'no number' => ['Sucre-Glace-Bleue!'],
    'no symbol' => ['SucreGlace2026'],
]);

it('links Pages, Users and Roles from the user menu only for users who can open them', function () {
    $links = [
        route('filament.admin.resources.pages.index'),
        route('filament.admin.resources.users.index'),
        route('filament.admin.resources.roles.index'),
    ];

    $this->actingAs($this->admin)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertOk()
        ->assertSee($links, escape: false);

    $this->actingAs(User::factory()->create()->assignRole(Role::Manager))
        ->get(route('filament.admin.pages.dashboard'))
        ->assertOk()
        ->assertDontSee($links[1], escape: false)
        ->assertDontSee($links[2], escape: false);
});
