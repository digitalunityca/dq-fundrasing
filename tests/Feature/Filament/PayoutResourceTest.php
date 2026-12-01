<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\PayoutMethod;
use App\Enums\Role;
use App\Filament\Resources\Payouts\Pages\CreatePayout;
use App\Filament\Resources\Payouts\Pages\EditPayout;
use App\Filament\Resources\Payouts\Pages\ListPayouts;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payout;
use App\Models\Store;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 20]);
});

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)->get(route('filament.admin.resources.payouts.index'))->assertForbidden();
});

it('lists only the payouts of the manager\'s stores', function () {
    $own = Payout::factory()->create(['campaign_id' => $this->campaign->id]);
    $foreign = Payout::factory()->create();
    $this->actingAs($this->manager);

    Livewire::test(ListPayouts::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign]);

    $this->get(route('filament.admin.resources.payouts.edit', $foreign))->assertNotFound();
});

it('prefills the amount with what the organization is still owed and records the payout', function () {
    Order::factory()->paid()->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 12345]);
    $this->actingAs($this->manager);

    Livewire::test(CreatePayout::class)
        ->fillForm(['campaign_id' => $this->campaign->id])
        ->assertSchemaStateSet(['amount' => '24,69'])
        ->fillForm(['method' => PayoutMethod::InteracTransfer->value, 'reference' => 'CA7Q2'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Payout::sole())
        ->amount_cents->toBe(2469)
        ->method->toBe(PayoutMethod::InteracTransfer);
});

it('edits a payout, showing its amount in dollars', function () {
    $payout = Payout::factory()->create(['campaign_id' => $this->campaign->id, 'amount_cents' => 5000]);
    $this->actingAs($this->manager);

    Livewire::test(EditPayout::class, ['record' => $payout->getRouteKey()])
        ->assertSchemaStateSet(['amount' => '50,00'])
        ->fillForm(['amount' => '75,25'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($payout->fresh()->amount_cents)->toBe(7525);
});
