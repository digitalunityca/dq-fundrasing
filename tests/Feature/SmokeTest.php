<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('serves the root landing page', function () {
    $this->get('/')->assertOk();
});

it('seeds a super admin for local development', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::firstWhere('email', 'admin@example.com')->hasRole(Role::SuperAdmin))->toBeTrue();
});
