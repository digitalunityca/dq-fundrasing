<?php

use App\Actions\Organizations\SaveOrganization;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->otherStore = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
});

it('creates an organization without any store: each campaign picks its own', function () {
    $organization = SaveOrganization::run($this->manager, [
        'name' => 'École Laurier',
        'contact_name' => 'Julie Directrice',
        'contact_email' => 'direction@example.com',
        'default_earned_percentage' => 15,
    ]);

    expect($organization->exists)->toBeTrue()
        ->and($organization->default_earned_percentage)->toBe('15.00');
});

it('lets a manager edit any organization, even one whose campaigns run in another store', function () {
    $organization = Organization::factory()->create();
    Campaign::factory()->for($this->otherStore)->for($organization)->create();

    SaveOrganization::run($this->manager, ['name' => 'Renommée', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 10], $organization);

    expect($organization->fresh()->name)->toBe('Renommée');
});

it('refuses store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);

    SaveOrganization::run($staff, ['name' => 'École Laurier', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);
})->throws(AuthorizationException::class);

it('refuses an organization name already used, even typed differently', function () {
    Organization::factory()->create(['name' => 'École Laurier']);

    SaveOrganization::run($this->manager, ['name' => 'ECOLE LAURIER', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);

it('requires a contact name', function () {
    SaveOrganization::run($this->manager, ['name' => 'École Laurier', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);
