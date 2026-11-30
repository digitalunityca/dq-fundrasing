<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create(['email' => 'admin@example.com'])->assignRole(Role::SuperAdmin);
});

it('signs in once the robot check passes', function () {
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'password', 'turnstile' => 'token'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->user()?->is($this->admin))->toBeTrue();
});

it('refuses to sign in without a passing robot check', function (?string $token, bool $passes) {
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => $passes])]);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'password', 'turnstile' => $token])
        ->call('authenticate')
        ->assertHasFormErrors(['turnstile'])
        ->assertDispatched('turnstile-reset');

    $this->assertGuest();
})->with([
    'no token' => [null, true],
    'failed check' => ['token', false],
]);

it('resets the robot check after a wrong password', function () {
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong', 'turnstile' => 'token'])
        ->call('authenticate')
        ->assertHasFormErrors(['email'])
        ->assertDispatched('turnstile-reset')
        ->assertSet('data.turnstile', null);

    $this->assertGuest();
});
