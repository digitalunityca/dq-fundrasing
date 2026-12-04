<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $this->staff->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for($this->store)->create();
    $this->customer = Customer::factory()->create(['first_name' => 'Hélène', 'last_name' => 'Tremblay', 'email' => 'helene@example.com']);
    $this->order = Order::factory()->paid()->for($this->customer)->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 5000, 'total_cents' => 5000]);
});

it('lists only the customers who ordered in the user\'s stores, found by exact email', function () {
    $foreign = Order::factory()->paid()->create()->customer;
    $this->actingAs($this->staff);

    Livewire::test(ListCustomers::class)
        ->assertCanSeeTableRecords([$this->customer])
        ->assertCanNotSeeTableRecords([$foreign])
        ->searchTable(' HELENE@example.com ')
        ->assertCanSeeTableRecords([$this->customer])
        ->searchTable('other@example.com')
        ->assertCanNotSeeTableRecords([$this->customer]);

    $this->get(route('filament.admin.resources.customers.view', $foreign))->assertNotFound();
});

it('shows the customer with only the orders of the user\'s stores', function () {
    $elsewhere = Order::factory()->paid()->for($this->customer)->create();
    $this->actingAs($this->staff);

    $this->get(route('filament.admin.resources.customers.view', $this->customer))
        ->assertOk()
        ->assertSee('Hélène Tremblay')
        ->assertSee('helene@example.com');

    Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $this->customer, 'pageClass' => ViewCustomer::class])
        ->assertCanSeeTableRecords([$this->order])
        ->assertCanNotSeeTableRecords([$elsewhere]);
});

it('is read-only', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::SuperAdmin));

    expect(auth()->user()->can('create', Customer::class))->toBeFalse()
        ->and(auth()->user()->can('update', $this->customer))->toBeFalse()
        ->and(auth()->user()->can('delete', $this->customer))->toBeFalse();
});
