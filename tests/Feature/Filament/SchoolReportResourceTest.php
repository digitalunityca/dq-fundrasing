<?php

use App\Actions\Reports\ExportSchoolReport;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\PayoutMethod;
use App\Enums\Role;
use App\Filament\Resources\SchoolReports\Pages\ListSchoolReports;
use App\Filament\Resources\SchoolReports\Pages\ViewSchoolReport;
use App\Filament\Resources\SchoolReports\RelationManagers\PayoutsRelationManager;
use App\Filament\Resources\SchoolReports\RelationManagers\StudentSalesRelationManager;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Payout;
use App\Models\School;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for(School::factory()->for($this->store))->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 20]);
});

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)->get(route('filament.admin.resources.school-reports.index'))->assertForbidden();
});

it('lists the published campaigns of the manager\'s stores with what each school is owed', function () {
    Order::factory()->paid()->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 10000]);
    $draft = Campaign::factory()->for($this->campaign->school)->create(['status' => CampaignStatus::Draft]);
    $foreign = Campaign::factory()->create(['status' => CampaignStatus::Scheduled]);
    $this->actingAs($this->manager);

    Livewire::test(ListSchoolReports::class)
        ->assertCanSeeTableRecords([$this->campaign])
        ->assertCanNotSeeTableRecords([$draft, $foreign])
        ->assertTableColumnStateSet('balance', Money::format(2000), $this->campaign);

    $this->get(route('filament.admin.resources.school-reports.view', $foreign))->assertNotFound();
    $this->get(route('filament.admin.resources.school-reports.view', $this->campaign))->assertOk();
});

it('shows the sales per student code', function () {
    $student = Student::factory()->for($this->campaign)->create();
    Order::factory()->paid()->forStudent($student)->create(['subtotal_cents' => 5000]);
    $this->actingAs($this->manager);

    Livewire::test(StudentSalesRelationManager::class, ['ownerRecord' => $this->campaign, 'pageClass' => ViewSchoolReport::class])
        ->assertCanSeeTableRecords([$student])
        ->assertTableColumnStateSet('earned', Money::format(1000), $student);
});

it('records a payout from the report, prefilled with the balance', function () {
    Order::factory()->paid()->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 10000]);
    $this->actingAs($this->manager);

    Livewire::test(PayoutsRelationManager::class, ['ownerRecord' => $this->campaign, 'pageClass' => ViewSchoolReport::class])
        ->mountAction(TestAction::make(CreateAction::class)->table())
        ->assertSchemaStateSet(['amount' => '20,00'])
        ->setActionData(['method' => PayoutMethod::Cash->value])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(Payout::sole())
        ->campaign_id->toBe($this->campaign->id)
        ->amount_cents->toBe(2000);
});

it('downloads the report as PDF and CSV', function () {
    $this->actingAs($this->manager);

    Livewire::test(ViewSchoolReport::class, ['record' => $this->campaign->getRouteKey()])
        ->callAction('download_pdf')
        ->assertFileDownloaded(ExportSchoolReport::fileName($this->campaign))
        ->callAction('download_csv')
        ->assertFileDownloaded(ExportSchoolReport::fileName($this->campaign, 'csv'));
});
