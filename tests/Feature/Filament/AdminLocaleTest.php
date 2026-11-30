<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Pages\EditProfile;
use App\Models\User;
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
