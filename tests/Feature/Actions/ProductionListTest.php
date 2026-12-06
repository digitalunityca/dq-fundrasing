<?php

use App\Actions\Reports\BuildProductionList;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Pages\ProductionList;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->store = Store::factory()->create(['name' => 'DQ Laval']);
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create();
    $this->day = today()->addDays(10);

    $category = Category::factory()->withSizes()->create();
    [$this->small, $this->large] = $category->sizes->all();
    $this->rainbow = Design::factory()->for($category)->create(['name_fr' => 'Arc-en-ciel', 'position' => 0]);
    $this->soccer = Design::factory()->for($category)->create(['name_fr' => 'Soccer', 'position' => 1]);
    $this->oreo = Flavour::factory()->create(['name_fr' => 'Oreo']);
});

function orderWith(string $state, array $items, array $attributes = []): Order
{
    $order = Order::factory()->{$state}()->create($attributes + ['campaign_id' => test()->campaign->id, 'pickup_date' => test()->day->toDateString()]);

    foreach ($items as [$design, $size, $quantity, $flavour]) {
        $order->items()->create(['design_id' => $design->id, 'size_id' => $size->id, 'flavour_id' => $flavour?->id, 'quantity' => $quantity, 'unit_price_cents' => $size->price_cents]);
    }

    return $order;
}

it('counts the cakes to make per design, size and flavour for the store and day, in catalogue order', function () {
    orderWith('paid', [[$this->soccer, $this->small, 1, null], [$this->rainbow, $this->large, 2, null]]);
    orderWith('pickedUp', [[$this->rainbow, $this->large, 1, null], [$this->rainbow, $this->large, 1, $this->oreo]]);
    orderWith('refunded', [[$this->rainbow, $this->large, 5, null]]);
    orderWith('cancelled', [[$this->rainbow, $this->large, 5, null]]);
    orderWith('paid', [[$this->rainbow, $this->large, 5, null]], ['pickup_date' => $this->day->copy()->addDay()->toDateString()]);
    orderWith('paid', [[$this->rainbow, $this->large, 5, null]], ['campaign_id' => Campaign::factory()->create()->id]);

    $list = BuildProductionList::run($this->store, $this->day);

    expect($list['cakes_count'])->toBe(5)
        ->and($list['orders'])->toHaveCount(2)
        ->and($list['lines']->map(fn (array $line): string => "{$line['design']} {$line['size']} {$line['flavour']} = {$line['quantity']}")->all())->toBe([
            'Arc-en-ciel 10 po rond  = 3',
            'Arc-en-ciel 10 po rond Oreo = 1',
            'Soccer 8 po rond  = 1',
        ])
        ->and(BuildProductionList::nextPickupDate($this->store)->toDateString())->toBe($this->day->toDateString())
        ->and(BuildProductionList::pickupDays($this->store))->toBe([
            $this->day->toDateString() => ['orders' => 2, 'cakes' => 5],
            $this->day->copy()->addDay()->toDateString() => ['orders' => 1, 'cakes' => 5],
        ]);
});

it('still names cakes whose design, category, size or flavour was archived after the order', function () {
    orderWith('paid', [[$this->rainbow, $this->large, 2, $this->oreo]]);
    collect([$this->rainbow->category, $this->rainbow, $this->large, $this->oreo])->each->delete();

    $list = BuildProductionList::run($this->store, $this->day);

    expect($list['lines']->sole())->toMatchArray(['design' => 'Arc-en-ciel', 'size' => '10 po rond', 'flavour' => 'Oreo', 'quantity' => 2])
        ->and($list['orders']->sole()->items->sole()->description('fr'))->toBe('Arc-en-ciel — 10 po rond, Oreo');
});

it('is open to store staff for their own store only, and prints as PDF', function () {
    SyncRolesAndPermissions::run();
    orderWith('paid', [[$this->rainbow, $this->small, 2, null]]);
    Store::factory()->create(['name' => 'DQ Autre']);
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);
    $this->actingAs($staff);

    $this->get(ProductionList::getUrl())->assertOk();

    Livewire::test(ProductionList::class)
        ->assertSchemaStateSet(['store_id' => $this->store->id, 'pickup_date' => $this->day->toDateString()], 'form')
        ->assertSee('Arc-en-ciel')
        ->assertSee($this->day->toDateString())
        ->assertDontSee('DQ Autre')
        ->callAction('download_pdf')
        ->assertFileDownloaded(BuildProductionList::fileName($this->store, $this->day));
});
