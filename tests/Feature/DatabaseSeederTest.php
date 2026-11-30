<?php

use App\Enums\Role;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds one account per role with their stores, and schools for every store', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::firstWhere('email', 'admin@example.com')->role())->toBe(Role::SuperAdmin)
        ->and(User::firstWhere('email', 'manager@example.com')->stores)->toHaveCount(2)
        ->and(User::firstWhere('email', 'staff@example.com')->stores)->toHaveCount(1)
        ->and(Store::count())->toBe(3)
        ->and(School::count())->toBe(6);
});

it('can run again without duplicating data', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Store::count())->toBe(3)
        ->and(School::count())->toBe(6);
});
