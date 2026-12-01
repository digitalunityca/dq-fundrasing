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
use App\Models\Organization;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->organization = Organization::factory()->for($this->store)->create(['name' => 'École Laurier', 'default_earned_percentage' => 18]);
    $this->design = Design::factory()->for(Category::factory()->withSizes())->create();
});

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)->get(route('filament.admin.resources.campaigns.index'))->assertForbidden();
});

it('lists only the campaigns of the manager\'s stores', function () {
    $own = Campaign::factory()->for($this->organization)->create();
    $foreign = Campaign::factory()->create();
    $this->actingAs($this->manager);

    Livewire::test(ListCampaigns::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign]);

    $this->get(route('filament.admin.resources.campaigns.edit', $foreign))->assertNotFound();
});

it('creates a campaign, prefilling the percentage from the organization and the subdomain from the organization and name', function () {
    $this->actingAs($this->manager);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCampaign::class)
        ->fillForm(['organization_id' => $this->organization->id])
        ->assertSchemaStateSet(['earned_percentage' => '18.00', 'slug' => 'ecole-laurier'])
        ->fillForm(['name' => 'Printemps 2027'])
        ->assertSchemaStateSet(['slug' => 'ecole-laurier-printemps-2027'])
        ->fillForm([
            'sale_starts_on' => '2027-03-01',
            'sale_ends_on' => '2027-03-14',
            'pickup_starts_on' => '2027-03-20',
            'pickup_ends_on' => '2027-03-22',
            "designs_{$this->design->category_id}" => [['design_id' => $this->design->id, 'size_ids' => $this->design->category->sizes->modelKeys(), 'flavour_ids' => []]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $campaign = Campaign::firstWhere('slug', 'ecole-laurier-printemps-2027');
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
    $campaign = Campaign::factory()->for($this->organization)->create();
    $campaign->designs()->create(['design_id' => $this->design->id])->sizes()->attach($this->design->category->sizes);
    Student::factory()->for($campaign)->create();
    $this->actingAs($this->manager);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->assertSchemaStateSet(["designs_{$this->design->category_id}" => [['design_id' => $this->design->id, 'size_ids' => $this->design->category->sizes->modelKeys(), 'flavour_ids' => []]]])
        ->assertFormFieldDisabled('campaign_tabs.general.slug')
        ->assertFormFieldDisabled('campaign_tabs.general.organization_id')
        ->fillForm(['name' => 'Renommée'])
        ->call('save')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect($campaign->fresh()->name)->toBe('Renommée');
});

it('publishes and duplicates from the edit page', function () {
    $campaign = Campaign::factory()->for($this->organization)->create(['slug' => 'laurier', 'name' => 'Printemps 2026']);
    $campaign->designs()->create(['design_id' => $this->design->id])->sizes()->attach($this->design->category->sizes);
    $this->actingAs($this->manager);

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->callAction('publish')
        ->assertHasNoActionErrors();

    expect($campaign->fresh()->status)->toBe(CampaignStatus::Scheduled);

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->callAction('duplicate')
        ->assertHasNoActionErrors();

    expect(Campaign::firstWhere('slug', 'ecole-laurier-printemps-2027'))
        ->status->toBe(CampaignStatus::Draft)
        ->name->toBe('Printemps 2027');
});

it('generates codes from the codes tab', function () {
    $campaign = Campaign::factory()->for($this->organization)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableAction('generateCodes', data: ['quantity' => 12])
        ->assertHasNoTableActionErrors()
        ->assertCountTableRecords(12);
});

it('refuses more than the batch limit in the codes form', function () {
    $campaign = Campaign::factory()->for($this->organization)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableAction('generateCodes', data: ['quantity' => 5000])
        ->assertHasTableActionErrors(['quantity' => 'max']);

    expect($campaign->students()->count())->toBe(0);
});

it('downloads the QR archive and sends it to the organization from the codes tab', function () {
    Mail::fake();
    $this->organization->update(['contact_email' => 'direction@laurier.example']);
    $campaign = Campaign::factory()->for($this->organization)->create(['slug' => 'laurier']);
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

it('stops following the names once the subdomain is typed by hand, and follows them again when cleared', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateCampaign::class)
        ->fillForm(['organization_id' => $this->organization->id, 'slug' => 'laurier'])
        ->fillForm(['name' => 'Printemps 2027'])
        ->assertSchemaStateSet(['slug' => 'laurier'])
        ->fillForm(['slug' => ''])
        ->assertSchemaStateSet(['slug' => 'ecole-laurier-printemps-2027']);
});

it('keeps following the names on a draft whose subdomain was never typed by hand', function () {
    $campaign = Campaign::factory()->for($this->organization)->create(['name' => 'Printemps 2027', 'slug' => 'ecole-laurier-printemps-2027']);
    $custom = Campaign::factory()->for($this->organization)->create(['name' => 'Automne 2027', 'slug' => 'laurier-automne']);
    $this->actingAs($this->manager);

    Livewire::test(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->fillForm(['name' => 'Printemps 2028'])
        ->assertSchemaStateSet(['slug' => 'ecole-laurier-printemps-2028']);

    Livewire::test(EditCampaign::class, ['record' => $custom->getRouteKey()])
        ->fillForm(['name' => 'Automne 2028'])
        ->assertSchemaStateSet(['slug' => 'laurier-automne']);
});

it('groups the designs by category and saves them in catalogue order', function () {
    $this->design->category->update(['position' => 2]);
    $firstCategory = Category::factory()->withSizes()->create(['position' => 1]);
    $firstDesign = Design::factory()->for($firstCategory)->create();
    $this->actingAs($this->manager);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCampaign::class)
        ->fillForm([
            'organization_id' => $this->organization->id,
            'name' => 'Printemps 2027',
            'sale_starts_on' => '2027-03-01',
            'sale_ends_on' => '2027-03-14',
            'pickup_starts_on' => '2027-03-20',
            'pickup_ends_on' => '2027-03-22',
            "designs_{$this->design->category_id}" => [['design_id' => $this->design->id, 'size_ids' => $this->design->category->sizes->modelKeys(), 'flavour_ids' => []]],
            "designs_{$firstCategory->id}" => [['design_id' => $firstDesign->id, 'size_ids' => $firstCategory->sizes->modelKeys(), 'flavour_ids' => []]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect(Campaign::sole()->designs->pluck('design_id')->all())->toBe([$firstDesign->id, $this->design->id]);
});

it('asks for at least one design', function () {
    $this->actingAs($this->manager);

    Livewire::test(CreateCampaign::class)
        ->fillForm([
            'organization_id' => $this->organization->id,
            'name' => 'Printemps 2027',
            'sale_starts_on' => '2027-03-01',
            'sale_ends_on' => '2027-03-14',
            'pickup_starts_on' => '2027-03-20',
            'pickup_ends_on' => '2027-03-22',
        ])
        ->fillForm(["designs_{$this->design->category_id}" => []])
        ->call('create')
        ->assertHasFormErrors(["designs_{$this->design->category_id}"]);

    expect(Campaign::count())->toBe(0);
});

it('starts a new campaign with every active design, with all their sizes', function () {
    $other = Design::factory()->for($this->design->category)->create();
    Design::factory()->for($this->design->category)->create(['is_active' => false]);
    $inactiveCategory = Category::factory()->withSizes()->create(['is_active' => false]);
    Design::factory()->for($inactiveCategory)->create();
    $this->actingAs($this->manager);

    $state = Livewire::test(CreateCampaign::class)->get('data');

    expect(collect($state["designs_{$this->design->category_id}"])->pluck('design_id')->sort()->values()->all())
        ->toBe(collect([$this->design->id, $other->id])->sort()->values()->all())
        ->and(collect($state["designs_{$this->design->category_id}"])->first()['size_ids'])->toBe($this->design->category->sizes->modelKeys())
        ->and($state["designs_{$inactiveCategory->id}"] ?? [])->toBe([]);
});

it('prefills a new campaign in catalogue order', function () {
    $this->design->update(['position' => 2]);
    $first = Design::factory()->for($this->design->category)->create(['position' => 1]);
    $this->actingAs($this->manager);

    $state = Livewire::test(CreateCampaign::class)->get('data');

    expect(collect($state["designs_{$this->design->category_id}"])->pluck('design_id')->all())->toBe([$first->id, $this->design->id]);
});

it('downloads or sends only the selected codes', function () {
    Mail::fake();
    $this->organization->update(['contact_email' => 'direction@laurier.example']);
    $campaign = Campaign::factory()->for($this->organization)->create(['slug' => 'laurier']);
    $students = Student::factory()->for($campaign)->count(3)->create();
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callTableBulkAction('downloadSelectedQrArchive', $students->take(2))
        ->assertFileDownloaded('codes-qr-laurier.zip')
        ->callTableBulkAction('sendSelectedQrArchive', $students->take(2))
        ->assertHasNoTableBulkActionErrors();

    Mail::assertQueued(QrArchiveMail::class, fn (QrArchiveMail $mail): bool => $mail->studentIds === $students->take(2)->modelKeys());
});

it('shows a code\'s QR and downloads its PNG and printable card', function () {
    $campaign = Campaign::factory()->for($this->organization)->create();
    $student = Student::factory()->for($campaign)->create(['code' => 'K7M2QP']);
    $this->actingAs($this->manager);

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->mountTableAction('viewQr', $student)
        ->assertSee('K7M2QP');

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callAction([TestAction::make('viewQr')->table($student), TestAction::make('downloadQrPng')])
        ->assertFileDownloaded('K7M2QP.png');

    Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $campaign, 'pageClass' => EditCampaign::class])
        ->callAction([TestAction::make('viewQr')->table($student), TestAction::make('downloadQrCard')])
        ->assertFileDownloaded('carte-qr-K7M2QP.pdf');
});
