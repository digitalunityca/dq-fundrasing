<?php

use App\Actions\Schools\SaveSchool;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\School;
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

it('creates a school in one of the manager\'s stores', function () {
    $school = SaveSchool::run($this->manager, [
        'store_id' => $this->store->id,
        'name' => 'École Laurier',
        'contact_name' => 'Julie Directrice',
        'contact_email' => 'direction@example.com',
        'default_earned_percentage' => 15,
    ]);

    expect($school->exists)->toBeTrue()
        ->and($school->store->is($this->store))->toBeTrue()
        ->and($school->default_earned_percentage)->toBe('15.00');
});

it('refuses a store the manager does not run', function () {
    SaveSchool::run($this->manager, [
        'store_id' => $this->otherStore->id,
        'name' => 'École Laurier',
        'default_earned_percentage' => 15,
    ]);
})->throws(AuthorizationException::class);

it('refuses to edit a school of another store, or move one there', function (string $case) {
    $school = $case === 'foreign school'
        ? School::factory()->for($this->otherStore)->create()
        : School::factory()->for($this->store)->create();
    $targetStore = $case === 'foreign school' ? $this->store : $this->otherStore;

    SaveSchool::run($this->manager, ['store_id' => $targetStore->id, 'name' => 'Renamed', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 10], $school);
})->with(['foreign school', 'move away'])->throws(AuthorizationException::class);

it('lets a Super Admin save a school in any store', function () {
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);

    $school = SaveSchool::run($admin, ['store_id' => $this->otherStore->id, 'name' => 'École Laurier', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);

    expect($school->store->is($this->otherStore))->toBeTrue();
});

it('refuses a school name already used in the store, even typed differently', function () {
    School::factory()->for($this->store)->create(['name' => 'École Laurier']);

    SaveSchool::run($this->manager, ['store_id' => $this->store->id, 'name' => 'ECOLE LAURIER', 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);

it('requires a contact name', function () {
    SaveSchool::run($this->manager, ['store_id' => $this->store->id, 'name' => 'École Laurier', 'default_earned_percentage' => 20]);
})->throws(ValidationException::class);

it('moves a school to another store only while it has no campaign', function (bool $hasCampaign, bool $campaignDeleted) {
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    $school = School::factory()->for($this->store)->create();

    if ($hasCampaign) {
        $campaign = Campaign::factory()->for($school)->create();
        $campaignDeleted && $campaign->delete();
    }

    $move = fn () => SaveSchool::run($admin, ['store_id' => $this->otherStore->id, 'name' => $school->name, 'contact_name' => 'Julie Directrice', 'default_earned_percentage' => 10], $school);

    if ($hasCampaign) {
        expect($move)->toThrow(ValidationException::class);
        expect($school->fresh()->store_id)->toBe($this->store->id);
    } else {
        $move();
        expect($school->fresh()->store_id)->toBe($this->otherStore->id);
    }
})->with([
    'without a campaign' => [false, false],
    'with a campaign' => [true, false],
    'with a deleted campaign' => [true, true],
]);
