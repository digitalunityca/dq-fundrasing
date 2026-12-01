<?php

use App\Actions\Orders\MarkOrderRefunded;
use App\Actions\Storefront\ConfirmPayment;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PaymentEvent;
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
    $order = Order::factory()->paid()->create(['campaign_id' => Campaign::factory()->for($store)->for(Organization::factory())->create()->id]);
    $payment = Payment::factory()->for($order)->succeeded()->create();

    MarkOrderRefunded::run($manager, $order);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Refunded)
        ->and(PaymentEvent::sole())
        ->source->toBe(PaymentEvent::SOURCE_ADMIN)
        ->user_id->toBe($manager->id);
});

it('keeps what Stripe returned with each transaction, without the client secret, and reads the key details from it', function () {
    $declined = new ProviderPayment('pi_123', 'pi_123_secret_x', false, [
        'id' => 'pi_123', 'object' => 'payment_intent', 'status' => 'requires_payment_method', 'amount' => 4999, 'currency' => 'cad',
        'client_secret' => 'pi_123_secret_x', 'webhook_event' => 'payment_intent.payment_failed', 'webhook_event_id' => 'evt_9',
        'last_payment_error' => ['code' => 'card_declined', 'decline_code' => 'insufficient_funds', 'message' => 'Your card has insufficient funds.', 'payment_method' => ['id' => 'pm_1', 'card' => ['brand' => 'visa', 'last4' => '9995', 'exp_month' => 4, 'exp_year' => 2030]]],
    ]);

    ConfirmPayment::run($this->payment, $declined, 'webhook');

    $event = PaymentEvent::sole();

    expect($event->payload)->not->toHaveKey('client_secret')
        ->and($event->payload['last_payment_error']['decline_code'])->toBe('insufficient_funds')
        ->and($event->details())->toMatchArray([
            __('Card') => 'Visa •••• 9995 · 04/2030',
            __('Decline code') => 'insufficient_funds',
            __('Error message') => 'Your card has insufficient funds.',
            __('Webhook event ID') => 'evt_9',
            __('PaymentIntent') => 'pi_123',
        ]);
});

it('reads the card and 3D Secure outcome from the expanded charge on return', function () {
    ConfirmPayment::run($this->payment, new ProviderPayment('pi_123', null, true, [
        'id' => 'pi_123', 'status' => 'succeeded', 'amount' => 4999, 'amount_received' => 4999,
        'latest_charge' => ['id' => 'ch_1', 'outcome' => ['risk_level' => 'normal', 'seller_message' => 'Payment complete.'], 'payment_method_details' => ['card' => ['brand' => 'mastercard', 'last4' => '4444', 'three_d_secure' => ['result' => 'authenticated']]]],
    ]), 'return');

    expect(PaymentEvent::sole()->details())->toMatchArray([
        __('Card') => 'Mastercard •••• 4444',
        __('3D Secure') => 'authenticated',
        __('Charge') => 'ch_1',
        __('Risk') => 'normal · Payment complete.',
    ]);
});
