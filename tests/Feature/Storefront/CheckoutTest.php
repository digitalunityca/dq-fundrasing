<?php

use App\Enums\CampaignStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Storefront\CheckoutPage;
use App\Mail\NewOrderNotice;
use App\Mail\OrderConfirmation;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\Tax;
use App\Payments\PaymentUnavailable;
use App\Payments\StripeConnector;
use App\Rules\Turnstile;
use App\Support\Cart;
use App\Support\CheckoutProgress;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->store = Store::factory()->withStripe()->create(['name' => 'DQ Laval']);
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create([
        'slug' => 'ecole-laurier',
        'status' => CampaignStatus::Scheduled,
        'sale_starts_on' => today()->subDay(),
        'sale_ends_on' => today()->addWeek(),
        'pickup_starts_on' => today()->addDays(9),
        'pickup_ends_on' => today()->addDays(11),
    ]);

    $category = Category::factory()->withSizes()->create();
    $this->size = $category->sizes->first();
    $this->offer = CampaignDesign::create(['campaign_id' => $this->campaign->id, 'design_id' => Design::factory()->for($category)->create(['name_fr' => 'Arc-en-ciel', 'name_en' => 'Rainbow'])->id, 'position' => 0]);
    $this->offer->sizes()->attach($this->size);

    $this->participant = Participant::factory()->for($this->campaign)->create(['name' => 'Léo Gagnon']);

    URL::defaults(['campaignSlug' => $this->campaign->slug]);
    app()->instance(Campaign::class, $this->campaign);
    fakeServices();

});

/** Fakes Cloudflare's robot check and Stripe, which reports the PaymentIntent with this status once created. */
function fakeServices(bool $robotCheckPasses = true, string $paymentStatus = 'succeeded'): void
{
    Http::swap(new HttpFactory);
    Http::fake([
        Turnstile::VERIFY_URL => Http::response(['success' => $robotCheckPasses]),
        StripeConnector::API.'/payment_intents' => Http::response(['object' => 'payment_intent', 'id' => 'pi_123', 'client_secret' => 'pi_123_secret_abc', 'status' => 'requires_payment_method']),
        StripeConnector::API.'/payment_intents/*' => Http::response(['object' => 'payment_intent', 'id' => 'pi_123', 'client_secret' => 'pi_123_secret_abc', 'status' => $paymentStatus]),
    ]);
}

function fillCheckout(array $overrides = [])
{
    return Livewire::test(CheckoutPage::class, ['campaign' => test()->campaign])
        ->set(array_merge([
            'firstName' => 'Hélène',
            'lastName' => "D'Amour",
            'email' => ' Helene@Example.com ',
            'phone' => '514-555-0123',
            'billingAddress' => ' 1600 boul. Le Corbusier ',
            'billingUnit' => 'app. 4',
            'billingCity' => 'Laval',
            'billingProvince' => 'QC',
            'billingPostalCode' => 'h7s1y9',
            'pickupDate' => test()->campaign->pickup_starts_on->toDateString(),
            'participant' => (string) test()->participant->id,
            'turnstileToken' => 'token',
        ], $overrides));
}

function pendingOrder(): Order
{
    Cart::for(test()->campaign)->add(test()->offer->id, test()->size->id, null, 2);
    fillCheckout()->call('placeOrder');

    return Order::sole();
}

function stripeWebhook(Store $store, array $event, ?string $secret = null)
{
    $secret ??= $store->paymentLink(PaymentMethod::sole())->credentials['webhook_secret'];
    $payload = json_encode($event);
    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    return test()->call('POST', 'https://'.config('platform.root_domain').'/webhooks/stripe/'.$store->id, [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        'CONTENT_TYPE' => 'application/json',
    ], $payload);
}

function paidSessionEvent(string $id = 'pi_123'): array
{
    return ['type' => 'payment_intent.succeeded', 'data' => ['object' => ['object' => 'payment_intent', 'id' => $id, 'status' => 'succeeded']]];
}

it('turns the cart into a pending order credited to the participant and opens the payment on the page', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id, null, 3);

    fillCheckout()->call('placeOrder')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertSet('clientSecret', 'pi_123_secret_abc')
        ->assertSet('publishableKey', $this->store->paymentLink(PaymentMethod::sole())->credentials['publishable_key'])
        ->assertSee('Payer 119,97')
        ->call('updateQuantity', Cart::for($this->campaign)->lines()->first()->key, 9);

    $order = Order::sole();

    expect($order)
        ->status->toBe(OrderStatus::PendingPayment)
        ->participant_id->toBe($this->participant->id)
        ->and($order->customer)->first_name->toBe('Hélène')
        ->email->toBe('helene@example.com')
        ->phone->toBe('(514) 555-0123')
        ->and($order)
        ->billing_address->toBe('1600 boul. Le Corbusier')
        ->billing_unit->toBe('app. 4')
        ->billing_city->toBe('Laval')
        ->billing_province->toBe('QC')
        ->billing_postal_code->toBe('H7S 1Y9')
        ->and($order->getRawOriginal('billing_address'))->not->toContain('Corbusier')
        ->and($order)->subtotal_cents->toBe(3 * 3999)
        ->total_cents->toBe(3 * 3999)
        ->number->toMatch('/^DQ-[A-Z2-9]{6}$/')
        ->and(Order::whereCustomerEmail('HELENE@example.com ')->exists())->toBeTrue()
        ->and($order->items->sole())->quantity->toBe(3)->unit_price_cents->toBe(3999)
        ->and($order->payments->sole())->external_id->toBe('pi_123')->status->toBe(PaymentStatus::Pending)
        ->and(json_encode($order->payments->sole()->events->pluck('payload')))->not->toContain('secret')
        ->and(Cart::for($this->campaign)->itemCount())->toBe(3);

    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === StripeConnector::API.'/payment_intents'
        && $request->hasHeader('Authorization', 'Bearer '.$this->store->paymentLink(PaymentMethod::sole())->credentials['secret_key'])
        && $request['amount'] === 3 * 3999
        && $request['currency'] === 'cad'
        && $request['metadata']['order_id'] === $order->id);
});

it('validates the buyer, the pickup day and the robot check', function () {
    fakeServices(robotCheckPasses: false);
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    // A mistake in the fields leaves the robot check alone: its token isn't spent.
    fillCheckout(['firstName' => '', 'email' => 'nope', 'phone' => '123', 'pickupDate' => $this->campaign->pickup_ends_on->copy()->addDay()->toDateString()])
        ->call('placeOrder')
        ->assertHasErrors(['firstName', 'email', 'phone', 'pickupDate'])
        ->assertHasNoErrors('turnstileToken')
        ->assertSet('turnstileToken', 'token')
        ->assertNotDispatched('turnstile-reset');

    Http::assertNotSent(fn (HttpRequest $request): bool => $request->url() === Turnstile::VERIFY_URL);

    // Valid fields, failed robot check: the widget is reset for a new token.
    fillCheckout()
        ->call('placeOrder')
        ->assertHasErrors(['turnstileToken'])
        ->assertSet('turnstileToken', '')
        ->assertDispatched('turnstile-reset');

    expect(Order::count())->toBe(0);
});

it('requires the billing address with a Canadian postal code, the unit being optional', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    fillCheckout(['billingAddress' => ' ', 'billingCity' => '', 'billingProvince' => 'XX', 'billingPostalCode' => 'D1A 1A1', 'billingUnit' => ''])
        ->call('placeOrder')
        ->assertHasErrors(['billingAddress', 'billingCity', 'billingProvince', 'billingPostalCode'])
        ->assertHasNoErrors('billingUnit');

    fillCheckout(['billingUnit' => ''])->call('placeOrder')->assertHasNoErrors();

    expect(Order::sole()->billing_unit)->toBeNull();
});

it('formats the postal code as the buyer leaves the field', function () {
    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('billingProvince', $this->store->province->value)
        ->set('billingPostalCode', ' h7s1y9 ')
        ->assertSet('billingPostalCode', 'H7S 1Y9')
        ->assertHasNoErrors('billingPostalCode');
});

it('refuses an email domain that does not exist and a phone number that is not ten digits', function () {
    fakeServices();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    fillCheckout(['email' => 'helene@nowhere.invalid', 'phone' => '(514) 555-012'])
        ->call('placeOrder')
        ->assertHasErrors(['email', 'phone']);

    expect(Order::count())->toBe(0);
});

it('marks the order paid once from the signed webhook and sends both emails', function () {
    Mail::fake();
    $order = pendingOrder();

    stripeWebhook($this->store, paidSessionEvent())->assertOk();
    stripeWebhook($this->store, paidSessionEvent())->assertOk();

    expect($order->fresh())->status->toBe(OrderStatus::Paid)->paid_at->not->toBeNull()
        ->and($order->payments->sole()->fresh())->status->toBe(PaymentStatus::Succeeded)->events->toHaveCount(3);

    Mail::assertQueued(OrderConfirmation::class, fn (OrderConfirmation $mail): bool => $mail->hasTo('helene@example.com') && $mail->locale === 'fr'
        && str_contains($mail->render(), '1600 boul. Le Corbusier, app. 4, Laval QC H7S 1Y9'));
    Mail::assertQueued(NewOrderNotice::class, fn (NewOrderNotice $mail): bool => $mail->hasTo($this->store->contact_email)
        && str_contains($mail->render(), '1600 boul. Le Corbusier, app. 4, Laval QC H7S 1Y9'));
    Mail::assertQueuedCount(2);
});

it('rejects webhooks with a bad signature or for another store', function () {
    Mail::fake();
    $order = pendingOrder();

    stripeWebhook($this->store, paidSessionEvent(), 'whsec_wrong')->assertStatus(400);
    stripeWebhook(Store::factory()->withStripe()->create(), paidSessionEvent())->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    Mail::assertNothingQueued();
});

it('confirms the payment with Stripe when the buyer returns, and empties the cart', function () {
    Mail::fake();
    $order = pendingOrder();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    $this->get($order->confirmationUrl().'&payment_intent=pi_123&redirect_status=succeeded')
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('Merci, Hélène !');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Cart::for($this->campaign)->isEmpty())->toBeTrue();
    Mail::assertQueuedCount(2);
});

it('shows payment pending until Stripe says paid, and needs the signed link', function () {
    fakeServices(paymentStatus: 'processing');
    $order = pendingOrder();

    $this->get($order->confirmationUrl().'&payment_intent=pi_123&redirect_status=succeeded')->assertOk()->assertSee('Paiement en attente');
    $this->get(storefrontUrlFor($order))->assertNotFound();
});

function storefrontUrlFor(Order $order): string
{
    return 'https://'.config('platform.root_domain').'/campagne/ecole-laurier/commande/'.$order->id;
}

it('renders the confirmation email in the buyer\'s language', function () {
    $order = pendingOrder();
    $order->update(['status' => OrderStatus::Paid, 'locale' => 'en']);

    $mail = (new OrderConfirmation($order))->locale('en');

    $mail->assertSeeInHtml($order->number)
        ->assertSeeInHtml('Rainbow')
        ->assertSeeInHtml('$79.98')
        ->assertSeeInHtml('Léo G.')
        ->assertSeeInHtml($this->store->name);

    expect((new OrderConfirmation($order))->locale('fr')->render())->toContain('Arc-en-ciel')->toContain('79,98');
});

it('fails to the error page, leaving the order pending, when the store has no payment keys', function () {
    $this->store->paymentMethods()->detach();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    // Already when the card form would open, before any order.
    expect(fn () => fillCheckout()->call('continueToPayment'))->toThrow(PaymentUnavailable::class)
        ->and(Order::count())->toBe(0);

    expect(fn () => fillCheckout()->call('placeOrder'))->toThrow(PaymentUnavailable::class)
        ->and(Order::sole()->status)->toBe(OrderStatus::PendingPayment);
    Http::assertNotSent(fn (HttpRequest $request): bool => str_starts_with($request->url(), StripeConnector::API));
});

it('checks each field as soon as the buyer leaves it, without the robot check', function () {
    Http::swap(new HttpFactory);
    Http::fake();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->set('email', 'helene@')
        ->assertHasErrors(['email'])
        ->assertHasNoErrors(['firstName', 'turnstileToken'])
        ->set('email', ' helene@example.com ')
        ->assertHasNoErrors(['email'])
        ->assertSet('email', 'helene@example.com')
        ->set('phone', '555-0123')
        ->assertHasErrors(['phone'])
        ->set('pickupDate', $this->campaign->pickup_ends_on->copy()->addDay()->toDateString())
        ->assertHasErrors(['pickupDate' => 'in'])
        ->assertSee('Choisissez un jour pendant la période de ramassage.');

    Http::assertNothingSent();
});

it('walks through the pickup day, the details and the card on one page', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    $checkout = Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('step', 1)
        ->call('choosePickupDate')
        ->assertHasErrors(['pickupDate' => 'required'])
        ->assertSet('step', 1)
        ->set('pickupDate', $this->campaign->pickup_starts_on->toDateString())
        ->call('choosePickupDate')
        ->assertSet('step', 2)
        ->assertSee('Le formulaire de carte s\'ouvre une fois vos coordonnées entrées.')
        ->assertDontSeeHtml('wire:key="turnstile"')
        ->set(['firstName' => 'Hélène', 'lastName' => 'Gagné', 'email' => 'h@example.com', 'phone' => '(514) 555-0123', 'billingAddress' => '1600 boul. Le Corbusier', 'billingCity' => 'Laval', 'billingProvince' => 'QC', 'billingPostalCode' => 'H7S 1Y9', 'participant' => Cart::GENERAL])
        ->call('continueToPayment')
        ->assertHasNoErrors()
        ->assertSet('step', 3)
        ->assertSet('orderId', null)
        ->assertSet('payAmount', 3999)
        ->assertSet('publishableKey', $this->store->paymentLink(PaymentMethod::sole())->credentials['publishable_key'])
        ->assertSee(['Payer 39,99', 'Hélène Gagné', '1600 boul. Le Corbusier, Laval QC H7S 1Y9'])
        // The robot check sits on the payment step, right above Pay.
        ->assertSeeHtmlInOrder(['x-ref="element"', 'wire:key="turnstile"', 'Payer 39,99']);

    // No order and no robot check until the buyer presses Pay.
    expect(Order::count())->toBe(0);
    Http::assertNothingSent();

    $checkout->set('turnstileToken', 'token')
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertReturned(fn ($returned): bool => $returned['clientSecret'] === 'pi_123_secret_abc' && $returned['returnUrl'] === Order::sole()->confirmationUrl())
        ->assertSet('orderId', Order::sole()->id)
        ->assertDontSeeHtml('wire:key="turnstile"');

    $checkout->call('goToStep', 3)->assertSet('step', 3)
        ->call('goToStep', 1)
        ->assertSet('step', 1)
        ->assertSet('orderId', null)
        ->assertSet('clientSecret', null);

    expect(Order::sole()->status)->toBe(OrderStatus::PendingPayment);
});

it('keeps the cart as it is on the payment step and asks again when it changed in another tab', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    $checkout = fillCheckout()->call('continueToPayment')->assertSet('step', 3);
    $key = Cart::for($this->campaign)->lines()->first()->key;

    $checkout->call('updateQuantity', $key, 5)->call('remove', $key);
    expect(Cart::for($this->campaign)->itemCount())->toBe(1);

    // Another tab adds a cake: back to the details, the robot check token kept.
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    $checkout->call('placeOrder')
        ->assertHasErrors(['cart'])
        ->assertReturned(null)
        ->assertSet('step', 2)
        ->assertSet('turnstileToken', 'token')
        ->assertSee('Votre panier a changé.');

    expect(Order::count())->toBe(0);
    Http::assertNotSent(fn (HttpRequest $request): bool => $request->url() === Turnstile::VERIFY_URL);
});

it('remembers the participant chosen on the campaign page and requires a choice when the campaign has participants', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);
    Cart::for($this->campaign)->chooseParticipant((string) $this->participant->id);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('participant', (string) $this->participant->id)
        ->set('participant', '')
        ->assertHasErrors(['participant' => 'required'])
        ->set('participant', '999999')
        ->assertHasErrors(['participant' => 'in'])
        ->set('pickupDate', $this->campaign->pickup_starts_on->toDateString())
        ->call('choosePickupDate')
        ->assertSee(['Qui encouragez-vous ?', 'Pour l\'organisation (général)', 'Léo G.']);
});

it('credits the order to the organization in general when the buyer chooses it', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    fillCheckout(['participant' => Cart::GENERAL])->call('placeOrder')->assertHasNoErrors();

    expect(Order::sole()->participant_id)->toBeNull();
});

it('links a returning buyer to their customer by email and keeps their latest name and phone', function () {
    $customer = Customer::factory()->create(['first_name' => 'Hélène', 'last_name' => 'Tremblay', 'email' => 'helene@example.com', 'phone' => '(450) 555-0000']);
    $earlier = Order::factory()->paid()->for($customer)->create();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id, null, 2);

    fillCheckout()->call('placeOrder')->assertHasNoErrors();
    $order = Order::query()->whereKeyNot($earlier->id)->sole();

    expect(Customer::count())->toBe(1)
        ->and($order->customer_id)->toBe($customer->id)
        ->and($customer->fresh())->last_name->toBe("D'Amour")->phone->toBe('(514) 555-0123')
        ->and($customer->orders()->pluck('id')->sort()->values()->all())->toBe([$earlier->id, $order->id]);
});

it('asks no participant when the campaign has none', function () {
    $this->participant->forceDelete();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    fillCheckout(['participant' => ''])->call('placeOrder')->assertHasNoErrors()
        ->assertDontSee('Qui encouragez-vous ?');

    expect(Order::sole()->participant_id)->toBeNull();
});

it('brings the buyer back to the step they reached with their entries, encrypted in the session', function () {
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->set('pickupDate', $this->campaign->pickup_starts_on->toDateString())
        ->call('choosePickupDate')
        ->set(['firstName' => 'Hélène', 'email' => 'helene@example', 'billingAddress' => '1600 boul. Le Corbusier', 'billingPostalCode' => 'H7S 1Y9', 'turnstileToken' => 'token']);

    expect(session()->get(CheckoutProgress::for($this->campaign)->sessionKey()))->not->toContain('Hélène')->not->toContain('Corbusier');

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('step', 2)
        ->assertSet('pickupDate', $this->campaign->pickup_starts_on->toDateString())
        ->assertSet('firstName', 'Hélène')
        ->assertSet('email', 'helene@example')
        ->assertSet('billingAddress', '1600 boul. Le Corbusier')
        ->assertSet('billingPostalCode', 'H7S 1Y9')
        ->assertSet('turnstileToken', '')
        ->call('goToStep', 1);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('step', 1)
        ->assertSet('firstName', 'Hélène');
});

it('reopens the payment of the pending order, unless the cart changed since', function () {
    fakeServices(paymentStatus: 'requires_payment_method');
    $order = pendingOrder();

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('step', 3)
        ->assertSet('orderId', $order->id)
        ->assertSet('clientSecret', 'pi_123_secret_abc')
        ->assertSet('firstName', 'Hélène');

    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertSet('step', 2)
        ->assertSet('orderId', null)
        ->assertSet('email', 'Helene@Example.com');

    expect(Order::sole()->status)->toBe(OrderStatus::PendingPayment);
});

it('shows the order and forgets the checkout once the order is paid', function () {
    Mail::fake();
    $order = pendingOrder();

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])
        ->assertRedirect($order->confirmationUrl());

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Cart::for($this->campaign)->isEmpty())->toBeTrue()
        ->and(CheckoutProgress::for($this->campaign)->get()['fields'])->toBe([]);
});

it('forgets the cart and the checkout entries once the campaign has ended', function () {
    fillCheckout();
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id);
    $this->campaign->update(['sale_ends_on' => today()->subDay()]);

    Livewire::test(CheckoutPage::class, ['campaign' => $this->campaign])->assertRedirect();

    expect(session()->has(CheckoutProgress::for($this->campaign)->sessionKey()))->toBeFalse()
        ->and(session()->has('cart.'.$this->campaign->id))->toBeFalse();
});

it('adds the taxes the category carries on the day the order is placed, and keeps a copy on the order', function () {
    $tvq = Tax::factory()->create();
    $tps = Tax::factory()->tps()->create();
    $this->size->category->taxRules()->create(['tax_id' => $tvq->id, 'starts_on' => today()]);
    $this->size->category->taxRules()->create(['tax_id' => $tps->id, 'starts_on' => today()->addDay()]);
    Cart::for($this->campaign)->add($this->offer->id, $this->size->id, null, 3);

    // 3 × 39,99 = 119,97; TVQ 9,975 % = 11,967 → 11,97; TPS only from tomorrow.
    expect(Cart::for($this->campaign)->taxCents())->toBe(1197);

    fillCheckout()->call('placeOrder')
        ->assertHasNoErrors()
        ->assertSee('TVQ (9,975')
        ->assertSee('Payer 131,94');

    $order = Order::sole();
    $tvq->update(['rate' => '10']);

    expect($order)->subtotal_cents->toBe(11997)->tax_cents->toBe(1197)->total_cents->toBe(13194)
        ->and($order->taxes->sole()->only(['tax_id', 'name_fr', 'rate', 'taxable_cents', 'amount_cents']))
        ->toBe(['tax_id' => $tvq->id, 'name_fr' => 'TVQ', 'rate' => '9.975', 'taxable_cents' => 11997, 'amount_cents' => 1197]);

    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === StripeConnector::API.'/payment_intents' && $request['amount'] === 13194);

    expect((new OrderConfirmation($order))->locale('en')->render())->toContain('QST (9.975%)')->toContain('$11.97')->toContain('$131.94');
});
