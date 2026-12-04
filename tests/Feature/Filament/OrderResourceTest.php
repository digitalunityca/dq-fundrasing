<?php

use App\Actions\Orders\ChangeOrderParticipant;
use App\Actions\Orders\MarkOrderRefunded;
use App\Actions\Reports\BuildProductionList;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\TransactionsRelationManager;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $this->staff->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 20]);
    $this->order = Order::factory()->paid()->for(Customer::factory()->state(['email' => 'helene@example.com']))->create(['campaign_id' => $this->campaign->id, 'number' => 'DQ-7K3M9P', 'subtotal_cents' => 10000, 'total_cents' => 10000]);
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

it('filters orders by organization and campaign, and by pickup and order dates', function () {
    $otherCampaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create(['status' => CampaignStatus::Scheduled]);
    $other = Order::factory()->paid()->create(['campaign_id' => $otherCampaign->id, 'pickup_date' => today()->addMonths(2)->toDateString()]);
    $this->actingAs($this->manager);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->order, $other])
        ->filterTable('origin', ['organization_id' => $this->campaign->organization_id])
        ->assertCanSeeTableRecords([$this->order])
        ->assertCanNotSeeTableRecords([$other])
        ->filterTable('origin', ['campaign_id' => $otherCampaign->id])
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$this->order])
        ->resetTableFilters()
        ->filterTable('pickup_date', ['from' => today()->addMonth()->toDateString()])
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$this->order]);
});

it('shows the order details and its transactions in tabs, with a link to Stripe', function () {
    $payment = Payment::factory()->for($this->order)->succeeded()->create(['external_id' => 'pi_abc']);
    $payment->recordEvent(PaymentEvent::SOURCE_WEBHOOK, ['webhook_event' => 'payment_intent.succeeded', 'status' => 'succeeded', 'amount' => 10000]);
    $this->actingAs($this->staff);

    $this->order->update(['billing_address' => '1600 boul. Le Corbusier', 'billing_unit' => 'app. 4', 'billing_city' => 'Laval', 'billing_province' => 'QC', 'billing_postal_code' => 'H7S 1Y9']);

    $this->get(route('filament.admin.resources.orders.view', $this->order))->assertOk()->assertSee(__('Details'))->assertSee(__('Transactions'))
        ->assertSee('1600 boul. Le Corbusier, app. 4')
        ->assertSee('Laval QC H7S 1Y9');

    Livewire::test(TransactionsRelationManager::class, ['ownerRecord' => $this->order, 'pageClass' => ViewOrder::class])
        ->assertCanSeeTableRecords($this->order->paymentEvents)
        ->assertSee('payment_intent.succeeded')
        ->assertSee('https://dashboard.stripe.com/test/payments/pi_abc')
        ->mountTableAction('details', $this->order->paymentEvents()->first())
        ->assertMountedActionModalSee(['payment_intent.succeeded', __('Stripe\'s full response')]);
});

it('lets a manager credit an order to another participant, or to the organization in general', function () {
    $participant = Participant::factory()->for($this->campaign)->create();
    $this->actingAs($this->manager);

    Livewire::test(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->callAction('changeParticipant', data: ['participant_id' => $participant->id])
        ->assertHasNoActionErrors();

    expect($this->order->fresh())->participant_id->toBe($participant->id)->subtotal_cents->toBe(10000);

    Livewire::test(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->callAction('changeParticipant', data: ['participant_id' => null]);

    expect($this->order->fresh()->participant_id)->toBeNull()
        ->and(fn () => ChangeOrderParticipant::run($this->manager, $this->order, Participant::factory()->create()->id))->toThrow(ValidationException::class)
        ->and(fn () => ChangeOrderParticipant::run($this->staff, $this->order, null))->toThrow(AuthorizationException::class);
});
