<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Schools\Pages\CreateSchool;
use App\Filament\Resources\Schools\Pages\EditSchool;
use App\Filament\Resources\Schools\Pages\ListSchools;
use App\Models\Campaign;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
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
            'logo' => [UploadedFile::fake()->image('logo.png', 400, 400)],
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
        ->fillForm(['contact_phone' => '450-555-0000', 'logo' => [UploadedFile::fake()->image('logo.png', 400, 400)]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction(DeleteAction::class);

    expect($school->fresh())
        ->contact_phone->toBe('(450) 555-0000')
        ->trashed()->toBeTrue();
});

it('locks the store field once the school has a campaign, even a deleted one', function () {
    $locked = School::factory()->for($this->store)->create();
    Campaign::factory()->for($locked)->create()->delete();
    $free = School::factory()->for($this->store)->create();
    $this->actingAs($this->manager);

    Livewire::test(EditSchool::class, ['record' => $locked->getRouteKey()])
        ->assertFormFieldDisabled('school_tabs.general.store_id')
        ->assertSee(__('The store can no longer be changed once a campaign exists.'))
        ->fillForm(['contact_name' => 'Julie Directrice', 'logo' => [UploadedFile::fake()->image('logo.png', 400, 400)]])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditSchool::class, ['record' => $free->getRouteKey()])
        ->assertFormFieldEnabled('school_tabs.general.store_id');

    expect($locked->fresh()->store_id)->toBe($this->store->id);
});

it('refuses a duplicate school name in the same store, in French for French users', function () {
    School::factory()->for($this->store)->create(['name' => 'École Laurier']);
    $this->manager->update(['locale' => 'fr']);
    app()->setLocale('fr');
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'ecole  LAURIER', 'default_earned_percentage' => 20])
        ->call('create')
        ->assertHasFormErrors(['name' => 'Cette succursale a déjà une école portant ce nom.']);

    expect(School::count())->toBe(1);
});

it('checks the contact fields and stores them cleaned up', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'École Laurier', 'contact_name' => 'Julie 2000', 'contact_phone' => '555-01', 'contact_email' => 'pas-un-courriel', 'default_earned_percentage' => 12.345])
        ->call('create')
        ->assertHasFormErrors(['contact_name', 'contact_phone', 'contact_email', 'default_earned_percentage']);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => '  École   Pierre-D’Iberville ', 'contact_name' => 'Josée  D’Amour', 'contact_phone' => '514-555-0199', 'contact_email' => ' Direction@Example.com ', 'default_earned_percentage' => 12.5, 'logo' => [UploadedFile::fake()->image('logo.png', 400, 400)]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(School::sole())
        ->name->toBe("École Pierre-D'Iberville")
        ->contact_name->toBe("Josée D'Amour")
        ->contact_email->toBe('direction@example.com');
});

it('stores an uploaded logo with a thumbnail, replacing the previous one', function () {
    $school = School::factory()->for($this->store)->create();
    $this->actingAs($this->manager);

    $uploadLogo = fn () => Livewire::test(EditSchool::class, ['record' => $school->getRouteKey()])
        ->fillForm(['logo' => [UploadedFile::fake()->image('logo.png', 600, 300)]])
        ->call('save')
        ->assertHasNoFormErrors();

    $uploadLogo();
    $firstLogo = $school->fresh()->getFirstMedia('logo');
    $uploadLogo();

    $logos = $school->fresh()->getMedia('logo');
    expect($logos)->toHaveCount(1)
        ->and($logos->first()->isNot($firstLogo))->toBeTrue()
        ->and($logos->first()->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and($logos->first()->disk)->toBe('public')
        ->and($logos->first()->getUrl('thumb'))->toStartWith('/storage/');
});

it('refuses a logo that is not an image', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'École Laurier', 'default_earned_percentage' => 20, 'logo' => [UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf')]])
        ->call('create')
        ->assertHasFormErrors(['logo']);
});

it('requires a contact name and a logo', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateSchool::class)
        ->fillForm(['name' => 'École Laurier', 'default_earned_percentage' => 20])
        ->call('create')
        ->assertHasFormErrors(['contact_name' => 'required', 'logo' => 'required']);
});
