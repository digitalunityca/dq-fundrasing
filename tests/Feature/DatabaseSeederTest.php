<?php

use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Size;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds one account per role with their stores, organizations for every store, a sample catalogue, campaigns and orders', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::firstWhere('email', 'admin@example.com')->role())->toBe(Role::SuperAdmin)
        ->and(User::firstWhere('email', 'manager@example.com')->stores)->toHaveCount(2)
        ->and(User::firstWhere('email', 'staff@example.com')->stores)->toHaveCount(1)
        ->and(Store::count())->toBe(3)
        ->and(Organization::count())->toBe(8)
        ->and(Lead::count())->toBe(5)
        ->and(Category::count())->toBe(4)
        ->and(Size::count())->toBe(7)
        ->and(Design::count())->toBe(7)
        ->and(Campaign::count())->toBe(8)
        ->and(Participant::count())->toBe(112)
        ->and(Order::count())->toBe(170)
        ->and(Lead::count())->toBe(5)
        ->and(Order::counted()->count())->toBeGreaterThan(0);
});

it('can run again without duplicating data', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Store::count())->toBe(3)
        ->and(Organization::count())->toBe(8)
        ->and(Lead::count())->toBe(5)
        ->and(Category::count())->toBe(4)
        ->and(Size::count())->toBe(7)
        ->and(Design::count())->toBe(7)
        ->and(Campaign::count())->toBe(8)
        ->and(Participant::count())->toBe(112)
        ->and(Order::count())->toBe(170);
});
