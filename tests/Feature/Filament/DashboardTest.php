<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\Role;
use App\Filament\Widgets\NextPickup;
use App\Filament\Widgets\OwedToOrganizations;
use App\Filament\Widgets\SalesOverview;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payout;
use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);

    $open = ['status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeek(), 'earned_percentage' => 20];
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create($open);
    $this->paidOut = Campaign::factory()->for($this->store)->for($this->campaign->organization)->create($open);
    $this->foreign = Campaign::factory()->create($open);

    foreach ([$this->campaign, $this->paidOut, $this->foreign] as $campaign) {
        Order::factory()->paid()->create(['campaign_id' => $campaign->id, 'subtotal_cents' => 10000]);
    }
    Order::factory()->refunded()->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 50000]);
    Payout::factory()->create(['campaign_id' => $this->paidOut->id, 'amount_cents' => 2000]);
});

it('shows the key numbers of the manager\'s stores only', function () {
    $this->actingAs($this->manager);

    Livewire::test(SalesOverview::class)
        ->assertSeeInOrder([__('Open campaigns'), '2', __('Sales before tax'), Money::format(20000), __('Paid orders'), '2', __('Owed to organizations'), Money::format(2000)]);

    Livewire::test(OwedToOrganizations::class)
        ->assertCanSeeTableRecords([$this->campaign])
        ->assertCanNotSeeTableRecords([$this->paidOut, $this->foreign]);
});

it('shows store staff their next pickups, not the sales figures', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);
    $this->actingAs($staff);

    expect(SalesOverview::canView())->toBeFalse()
        ->and(OwedToOrganizations::canView())->toBeFalse()
        ->and(NextPickup::canView())->toBeTrue();

    $this->get(route('filament.admin.pages.dashboard'))->assertOk()->assertSeeLivewire(NextPickup::class)->assertDontSeeLivewire(SalesOverview::class);
});
