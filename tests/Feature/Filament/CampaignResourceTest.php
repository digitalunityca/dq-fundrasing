<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\Role;
use App\Filament\Resources\Campaigns\Pages\CreateCampaign;
use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Filament\Resources\Campaigns\Pages\ListCampaigns;
use App\Filament\Resources\Campaigns\RelationManagers\StudentsRelationManager;
use App\Mail\QrArchiveMail;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Design;
use App\Models\School;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->school = School::factory()->for($this->store)->create(['name' => 'École Laurier', 'default_earned_percentage' => 18]);
    $this->design = Design::factory()->for(Category::factory()->withSizes())->create();
});

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)->get(route('filament.admin.resources.campaigns.index'))->assertForbidden();
});

it('lists only the campaigns of the manager\'s stores', function () {
    $own = Campaign::factory()->for($this->school)->create();
    $foreign = Campaign::factory()->create();
    $this->actingAs($this->manager);

    Livewire::test(ListCampaigns::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign]);

    $this->get(route('filament.admin.resources.campaigns.edit', $foreign))->assertNotFound();
});

it('creates a campaign, prefilling the percentage and subdomain from the school', function () {
    $this->actingAs($this->manager);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCampaign::class)
        ->fillForm(['school_id' => $this->school->id])
        ->assertSchemaStateSet(['earned_percentage' => '18.00', 'slug' => 'ecole-laurier'])
        ->fillForm([
            'name' => 'Printemps 2027',
            'sale_starts_on' => '2027-03-01',
            'sale_ends_on' => '2027-03-14',
            'pickup_starts_on' => '2027-03-20',
            'pickup_ends_on' => '2027-03-22',
            'designs' => [['design_id' => $this->design->id, 'size_ids' => $this->design->category->sizes->modelKeys(), 'flavour_ids' => []]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $campaign = Campaign::firstWhere('slug', 'ecole-laurier');
    expect($campaign->store_id)->toBe($this->store->id)
        ->and($campaign->designs)->toHaveCount(1);
});

it('flags pickup dates before the end of sales in the form', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateCampaign::class)
        ->fillForm(['sale_starts_on' => '2027-03-01', 'sale_ends_on' => '2027-03-14', 'pickup_starts_on' => '2027-03-10'])
        ->call('create')
        ->assertHasFormErrors(['pickup_starts_on' => 'after_or_equal']);
});

it('fills the edit form with the designs and shows the subdomain locked once codes exist', function () {
    $campaign = Campaign::factory()->for($this->school)->create();
    $campaign->designs()->create(['design_id' => $this->design->id])->sizes()->attach($this->design->category->sizes);
    Student::factory()->for($campaign)->create();
    $this->actingAs($this->manager);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->assertSchemaStateSet(['designs' => [['design_id' => $this->design->id, 'size_ids' => $this->design->category->sizes->modelKeys(), 'flavour_ids' => []]]])
        ->assertFormFieldDisabled('slug')
        ->assertFormFieldDisabled('school_id')
        ->fillForm(['name' => 'Renommée'])
        ->call('save')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect($campaign->fresh()->name)->toBe('Renommée');
});

it('publishes and duplicates from the edit page', function () {
    $campaign = Campaign::factory()->for($this->school)->create(['slug' => 'laurier']);
    $campaign->designs()->create(['design_id' => $this->design->id])->sizes()->attach($this->design->category->sizes);
    $this->actingAs($this->manager);

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->callAction('publish')
        ->assertHasNoActionErrors();

    expect($campaign->fresh()->status)->toBe(CampaignStatus::Scheduled);

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->callAction('duplicate', ['slug' => 'laurier-2028'])
        ->assertHasNoActionErrors();

    expect(Campaign::firstWhere('slug', 'laurier-2028'))
        ->status->toBe(CampaignStatus::Draft)
        ->name->toBe($campaign->name);
});

it('generates codes from the codes tab', function () {
    $campaign = Campaign::factory()->for($this->school)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableAction('generateCodes', data: ['quantity' => 12])
        ->assertHasNoTableActionErrors()
        ->assertCountTableRecords(12);
});

it('refuses more than the batch limit in the codes form', function () {
    $campaign = Campaign::factory()->for($this->school)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableAction('generateCodes', data: ['quantity' => 5000])
        ->assertHasTableActionErrors(['quantity' => 'max']);

    expect($campaign->students()->count())->toBe(0);
});

it('downloads the QR archive and sends it to the school from the codes tab', function () {
    Mail::fake();
    $this->school->update(['contact_email' => 'direction@laurier.example']);
    $campaign = Campaign::factory()->for($this->school)->create(['slug' => 'laurier']);
    Student::factory()->for($campaign)->count(2)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableAction('downloadQrArchive')
        ->assertFileDownloaded('codes-qr-laurier.zip')
        ->callTableAction('sendQrArchive')
        ->assertHasNoTableActionErrors()
        ->assertNotified('Archive QR en route vers direction@laurier.example.');

    Mail::assertQueued(QrArchiveMail::class);
});
