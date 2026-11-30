<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Schools\Pages\CreateSchool;
use App\Filament\Resources\Schools\Pages\EditSchool;
use App\Filament\Resources\Schools\Pages\ListSchools;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->otherStore = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
});

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)
        ->get(route('filament.admin.resources.schools.index'))
        ->assertForbidden();
});

it('lists only the schools of the manager\'s stores', function () {
    $own = School::factory()->for($this->store)->create();
    $foreign = School::factory()->for($this->otherStore)->create();
    $this->actingAs($this->manager);

    Livewire::test(ListSchools::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('lists every school for a Super Admin', function () {
    $schools = School::factory()->count(2)->sequence(['store_id' => $this->store->id], ['store_id' => $this->otherStore->id])->create();
    $this->actingAs(User::factory()->create()->assignRole(Role::SuperAdmin));

    Livewire::test(ListSchools::class)->assertCanSeeTableRecords($schools);
});

it('does not open a school of another store', function () {
    $foreign = School::factory()->for($this->otherStore)->create();

    $this->actingAs($this->manager)
        ->get(route('filament.admin.resources.schools.edit', $foreign))
        ->assertNotFound();
});

it('creates a school with its contact, pre-selecting the manager\'s only store', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->assertSchemaStateSet([
            'store_id' => $this->store->id,
            'default_earned_percentage' => config('platform.default_school_earned_percentage'),
        ])
        ->fillForm([
            'name' => 'École Laurier',
            'contact_name' => 'Julie Directrice',
            'contact_email' => 'direction@example.com',
            'contact_phone' => '514-555-0199',
            'default_earned_percentage' => 18,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $school = School::firstWhere('name', 'École Laurier');
    expect($school->store->is($this->store))->toBeTrue()
        ->and($school->contact_email)->toBe('direction@example.com');
});

it('rejects a store outside the manager\'s list', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'École Laurier', 'store_id' => $this->otherStore->id, 'default_earned_percentage' => 18])
        ->call('create')
        ->assertHasFormErrors(['store_id']);

    expect(School::count())->toBe(0);
});

it('rejects a percentage above 100', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'École Laurier', 'default_earned_percentage' => 120])
        ->call('create')
        ->assertHasFormErrors(['default_earned_percentage']);
});

it('edits and soft deletes a school', function () {
    $school = School::factory()->for($this->store)->create();
    $this->actingAs($this->manager);

    Livewire::test(EditSchool::class, ['record' => $school->getRouteKey()])
        ->fillForm(['contact_phone' => '450-555-0000'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction(DeleteAction::class);

    expect($school->fresh())
        ->contact_phone->toBe('450-555-0000')
        ->trashed()->toBeTrue();
});
