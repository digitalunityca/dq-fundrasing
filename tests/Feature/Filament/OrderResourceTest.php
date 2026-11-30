<?php

use App\Actions\Orders\MarkOrderRefunded;
use App\Actions\Reports\BuildProductionList;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $this->staff->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for(School::factory()->for($this->store))->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 20]);
    $this->order = Order::factory()->paid()->create(['campaign_id' => $this->campaign->id, 'number' => 'DQ-7K3M9P', 'buyer_email' => 'helene@example.com', 'subtotal_cents' => 10000, 'total_cents' => 10000]);
});

it('lists only the orders of the user\'s stores, found by number or exact email', function () {
    $foreign = Order::factory()->paid()->create(['number' => 'DQ-ZZZZZZ']);
    $this->actingAs($this->staff);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->order])
        ->assertCanNotSeeTableRecords([$foreign])
        ->searchTable('7k3m')
        ->assertCanSeeTableRecords([$this->order])
        ->searchTable(' HELENE@example.com ')
        ->assertCanSeeTableRecords([$this->order])
        ->searchTable('other@example.com')
        ->assertCanNotSeeTableRecords([$this->order]);

    $this->get(route('filament.admin.resources.orders.view', $foreign))->assertNotFound();
});

it('lets a manager mark a paid order refunded, which takes it out of sales and production', function () {
    $this->actingAs($this->manager);

    Livewire::test(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->callAction('markRefunded')
        ->assertNotified();

    expect($this->order->fresh())->status->toBe(OrderStatus::Refunded)->refunded_at->not->toBeNull()
        ->and($this->campaign->fresh()->earnedCents())->toBe(0)
        ->and(BuildProductionList::run($this->store, $this->order->pickup_date)['orders'])->toHaveCount(0);
});

it('hides the refund from store staff and refuses unpaid orders', function () {
    $this->actingAs($this->staff);
    Livewire::test(ViewOrder::class, ['record' => $this->order->getRouteKey()])->assertActionHidden('markRefunded');

    $pending = Order::factory()->create(['campaign_id' => $this->campaign->id]);

    expect(fn () => MarkOrderRefunded::run($this->manager, $pending))->toThrow(ValidationException::class);
});
