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

it('creates an organization in one of the manager\'s stores', function () {
    $organization = SaveOrganization::run($this->manager, [
        'store_id' => $this->store->id,
        'name' => 'École Laurier',
        'contact_name' => 'Julie Directrice',
        'contact_email' => 'direction@example.com',
        'default_earned_percentage' => 15,
    ]);

    expect($organization->exists)->toBeTrue()
        ->and($organization->store->is($this->store))->toBeTrue()
        ->and($organization->default_earned_percentage)->toBe('15.00');
});

it('refuses a store the manager does not run', function () {
    SaveOrganization::run($this->manager, [
        'store_id' => $this->otherStore->id,
        'name' => 'École Laurier',
        'default_earned_percentage' => 15,
    ]);
})->throws(AuthorizationException::class);

it('refuses to edit an organization of another store, or move one there', function (string $case) {
    $organization = $case === 'foreign organization'
        ? Organization::factory()->for($this->otherStore)->create()
        : Organization::factory()->for($this->store)->create();
    $targetStore = $case === 'foreign organization' ? $this->store : $this->otherStore;

    SaveOrganization::run($this->manager, ['store_id' => $targetStore->id, 'name' => 'Renamed', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 10], $organization);
})->with(['foreign organization', 'move away'])->throws(AuthorizationException::class);

it('lets a Super Admin save an organization in any store', function () {
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);

    $organization = SaveOrganization::run($admin, ['store_id' => $this->otherStore->id, 'name' => 'École Laurier', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);

    expect($organization->store->is($this->otherStore))->toBeTrue();
});

it('refuses an organization name already used in the store, even typed differently', function () {
    Organization::factory()->for($this->store)->create(['name' => 'École Laurier']);

    SaveOrganization::run($this->manager, ['store_id' => $this->store->id, 'name' => 'ECOLE LAURIER', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);

it('requires a contact name', function () {
    SaveOrganization::run($this->manager, ['store_id' => $this->store->id, 'name' => 'École Laurier', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);

it('moves an organization to another store only while it has no campaign', function (bool $hasCampaign, bool $campaignDeleted) {
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    $organization = Organization::factory()->for($this->store)->create();

    if ($hasCampaign) {
        $campaign = Campaign::factory()->for($organization)->create();
        $campaignDeleted && $campaign->delete();
    }

    $move = fn () => SaveOrganization::run($admin, ['store_id' => $this->otherStore->id, 'name' => $organization->name, 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 10], $organization);

    if ($hasCampaign) {
        expect($move)->toThrow(ValidationException::class);
        expect($organization->fresh()->store_id)->toBe($this->store->id);
    } else {
        $move();
        expect($organization->fresh()->store_id)->toBe($this->otherStore->id);
    }
})->with([
    'without a campaign' => [false, false],
    'with a campaign' => [true, false],
    'with a deleted campaign' => [true, true],
]);
