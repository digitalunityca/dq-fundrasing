<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Pages\EditProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
});

it('shows the admin panel in the user\'s language', function (Locale $locale, string $dashboardTitle) {
    $user = User::factory()->create(['locale' => $locale])->assignRole(Role::Manager);

    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertOk()
        ->assertSee($dashboardTitle);
})->with([
    'French' => [Locale::French, 'Tableau de bord'],
    'English' => [Locale::English, 'Dashboard'],
]);

it('lets users change their language from the profile page', function () {
    $user = User::factory()->create(['locale' => Locale::French])->assignRole(Role::Manager);
    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->fillForm(['locale' => Locale::English->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh()->locale)->toBe(Locale::English);
});

it('asks for the current password before changing it', function () {
    $user = User::factory()->create(['password' => 'Ancien-Mot-2026!'])->assignRole(Role::Manager);
    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->fillForm(['password' => 'Nouveau-Mot-2026!', 'passwordConfirmation' => 'Nouveau-Mot-2026!'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    Livewire::test(EditProfile::class)
        ->fillForm(['currentPassword' => 'mauvais', 'password' => 'Nouveau-Mot-2026!', 'passwordConfirmation' => 'Nouveau-Mot-2026!'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    Livewire::test(EditProfile::class)
        ->fillForm(['currentPassword' => 'Ancien-Mot-2026!', 'password' => 'Nouveau-Mot-2026!', 'passwordConfirmation' => 'Nouveau-Mot-2026!'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('Nouveau-Mot-2026!', $user->fresh()->password))->toBeTrue();
});

it('applies the password rule on the profile page', function () {
    $user = User::factory()->create(['password' => 'Ancien-Mot-2026!'])->assignRole(Role::Manager);
    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->fillForm(['currentPassword' => 'Ancien-Mot-2026!', 'password' => 'simple', 'passwordConfirmation' => 'simple'])
        ->call('save')
        ->assertHasFormErrors(['password']);
});

it('saves the profile without the current password when the password and email stay the same', function () {
    $user = User::factory()->create()->assignRole(Role::Manager);
    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Marie Tremblay'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh()->name)->toBe('Marie Tremblay');
});
