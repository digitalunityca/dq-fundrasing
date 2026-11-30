<?php

use App\Actions\Orders\MarkOrderRefunded;
use App\Actions\Storefront\ConfirmPayment;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use App\Payments\ProviderPayment;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->order = Order::factory()->create(['total_cents' => 4999]);
    $this->payment = Payment::factory()->for($this->order)->create(['external_id' => 'pi_123']);
});

function intent(string $status, ?string $event = null, bool $live = false): ProviderPayment
{
    return new ProviderPayment('pi_123', null, $status === 'succeeded', array_filter([
        'id' => 'pi_123', 'object' => 'payment_intent', 'status' => $status, 'amount' => 4999, 'livemode' => $live, 'webhook_event' => $event,
    ], fn ($value) => $value !== null));
}

it('logs each report of the payment as a transaction', function () {
    ConfirmPayment::run($this->payment, intent('requires_payment_method', 'payment_intent.payment_failed'), 'webhook');
    ConfirmPayment::run($this->payment, intent('succeeded'), 'return');
    ConfirmPayment::run($this->payment, intent('succeeded', 'payment_intent.succeeded'), 'webhook');

    expect($this->order->paymentEvents()->orderBy('payment_events.id')->get()->map->only(['source', 'type', 'provider_status', 'amount_cents'])->all())->toBe([
        ['source' => 'webhook', 'type' => 'payment_intent.payment_failed', 'provider_status' => 'requires_payment_method', 'amount_cents' => 4999],
        ['source' => 'return', 'type' => null, 'provider_status' => 'succeeded', 'amount_cents' => 4999],
        ['source' => 'webhook', 'type' => 'payment_intent.succeeded', 'provider_status' => 'succeeded', 'amount_cents' => 4999],
    ])->and($this->payment->fresh()->status)->toBe(PaymentStatus::Succeeded);
});

it('marks a declined payment failed', function () {
    ConfirmPayment::run($this->payment, intent('requires_payment_method', 'payment_intent.payment_failed'), 'webhook');

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Failed);
});

it('links to the test or live Stripe dashboard', function () {
    expect($this->payment->dashboardUrl())->toBe('https://dashboard.stripe.com/test/payments/pi_123');

    $this->payment->update(['responses' => [['source' => 'create', 'data' => ['livemode' => true]]]]);

    expect($this->payment->fresh()->dashboardUrl())->toBe('https://dashboard.stripe.com/payments/pi_123');
});

it('marks the paid payment refunded, with who did it, when the order is marked refunded', function () {
    SyncRolesAndPermissions::run();
    $store = Store::factory()->create();
    $manager = User::factory()->create()->assignRole(Role::Manager);
    $manager->stores()->attach($store);
    $order = Order::factory()->paid()->create(['campaign_id' => Campaign::factory()->for(School::factory()->for($store))->create()->id]);
    $payment = Payment::factory()->for($order)->succeeded()->create();

    MarkOrderRefunded::run($manager, $order);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Refunded)
        ->and(PaymentEvent::sole())
        ->source->toBe(PaymentEvent::SOURCE_ADMIN)
        ->user_id->toBe($manager->id);
});
