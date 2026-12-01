<?php

namespace App\Livewire\Storefront;

use App\Actions\Storefront\ConfirmPayment;
use App\Actions\Storefront\PlaceOrder;
use App\Actions\Storefront\StartPayment;
use App\Enums\CampaignStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Province;
use App\Models\Campaign;
use App\Models\Order;
use App\Payments\PaymentConnectors;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Rules\PostalCode;
use App\Rules\Turnstile;
use App\Support\Cart;
use App\Support\CheckoutProgress;
use App\Support\Storefront;
use App\Support\Text;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Guest checkout in three steps on one page: 1. pickup day, 2. buyer
 * details with the billing address (Google's address search fills it,
 * every field stays editable) and the participant supported (when the
 * campaign has any), 3. card details in Stripe's Payment Element with the
 * robot check (Turnstile) right above the Pay button. The pending order and
 * its Stripe payment are created only when Pay is pressed and the robot
 * check passes (Stripe's "deferred intent" flow), then the card is charged.
 *
 * What the buyer entered and the step they reached are kept (see
 * CheckoutProgress), so coming back after a refresh or a closed browser
 * reopens the same step with the fields filled in.
 */
#[Layout('storefront.layout')]
class CheckoutPage extends Component
{
    public Campaign $campaign;

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $billingAddress = '';

    public string $billingUnit = '';

    public string $billingCity = '';

    /** A Province value; starts at the store's province. */
    public string $billingProvince = '';

    public string $billingPostalCode = '';

    public string $pickupDate = '';

    /** The participant's id, or Cart::GENERAL; prefilled from the campaign page, asked only when the campaign has participants. */
    public string $participant = '';

    public string $turnstileToken = '';

    /** The open step: 1 pickup day, 2 details, 3 payment (the order is created when the buyer pays). */
    #[Locked]
    public int $step = 1;

    /** Set once the order is created and the buyer is on the payment step. */
    #[Locked]
    public ?int $orderId = null;

    #[Locked]
    public ?string $clientSecret = null;

    #[Locked]
    public ?string $publishableKey = null;

    /** The total the card form opened with; the order must charge the same. */
    #[Locked]
    public ?int $payAmount = null;

    public function mount(Campaign $campaign): void
    {
        $this->campaign = $campaign;

        if ($campaign->currentStatus() !== CampaignStatus::Open) {
            Cart::for($campaign)->clear();
            $this->redirect(Storefront::route('campaign'));

            return;
        }

        $this->participant = Cart::for($campaign)->participantChoice() ?? '';
        $this->billingProvince = $campaign->store->province?->value ?? Province::Quebec->value;

        if ($this->pickupDates()->count() === 1) {
            $this->pickupDate = $this->pickupDates()->keys()->first();
        }

        $this->restoreProgress();
    }

    /**
     * Brings back what the buyer entered and the step they reached. An order
     * already paid ends the checkout; one still waiting for its card reopens
     * the payment, unless the cart changed since or Stripe can't resume it.
     */
    private function restoreProgress(): void
    {
        $progress = CheckoutProgress::for($this->campaign)->get();

        foreach ($progress['fields'] as $field => $value) {
            if ($value !== '') {
                $this->{$field} = $value;
            }
        }

        if (! $this->pickupDates()->has($this->pickupDate)) {
            $this->pickupDate = $this->pickupDates()->count() === 1 ? $this->pickupDates()->keys()->first() : '';
        }

        if ($this->pickupDate === '') {
            $this->step = 1;
        } else {
            $this->step = min($progress['step'], 2);
        }

        if ($progress['step'] === 3 && $progress['order_id'] !== null && $this->step === 2 && $this->resumePayment($progress['order_id'])) {
            return;
        }

        $this->saveProgress();
    }

    /** Returns true when the order turned out paid and the checkout ended. */
    private function resumePayment(int $orderId): bool
    {
        $order = Order::query()->where('campaign_id', $this->campaign->id)->find($orderId);
        $payment = $order?->payments()->latest('id')->first();

        if ($order === null || $payment === null) {
            return false;
        }

        if (in_array($order->status, OrderStatus::counted(), true)) {
            $this->finish($order);

            return true;
        }

        if ($order->status !== OrderStatus::PendingPayment || $payment->status !== PaymentStatus::Pending || $order->total_cents !== Cart::for($this->campaign)->totalCents()) {
            return false;
        }

        try {
            $connector = app(PaymentConnectors::class)->forStore($this->campaign->store);
            $providerPayment = $connector->retrievePayment($payment->external_id);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        if ($providerPayment->isPaid) {
            ConfirmPayment::run($payment, $providerPayment, 'return');
            $this->finish($order);

            return true;
        }

        if ($providerPayment->clientSecret === null || ($providerPayment->raw['status'] ?? null) === 'canceled') {
            return false;
        }

        $this->orderId = $order->id;
        $this->clientSecret = $providerPayment->clientSecret;
        $this->publishableKey = $connector->publishableKey();
        $this->step = 3;

        return false;
    }

    /** The order went through (perhaps in another tab): empty the cart and show the order. */
    private function finish(Order $order): void
    {
        Cart::for($this->campaign)->clear();
        $this->redirect($order->confirmationUrl());
    }

    /** Keeps the buyer's entries and step for when they come back. */
    private function saveProgress(): void
    {
        CheckoutProgress::for($this->campaign)->save(
            collect(CheckoutProgress::FIELDS)->mapWithKeys(fn (string $field): array => [$field => $this->{$field}])->all(),
            $this->step,
            $this->orderId,
        );
    }

    /** Step 1 → 2 once a day of the pickup period is picked. */
    public function choosePickupDate(): void
    {
        $this->validateOnly('pickupDate');
        $this->step = 2;
        $this->saveProgress();
    }

    /** Reopens an earlier step; an order already created is left pending and never counts. */
    public function goToStep(int $step): void
    {
        if ($step < 1 || $step >= $this->step) {
            return;
        }

        $this->orderId = null;
        $this->clientSecret = null;
        $this->publishableKey = null;
        $this->payAmount = null;
        $this->step = $step;
        $this->saveProgress();
    }

    public function updateQuantity(string $key, int $quantity): void
    {
        if ($this->step === 3 || $this->orderId !== null) {
            return;
        }

        Cart::for($this->campaign)->update($key, $quantity);
        $this->dispatch('cart-updated');
    }

    public function remove(string $key): void
    {
        if ($this->step === 3 || $this->orderId !== null) {
            return;
        }

        Cart::for($this->campaign)->remove($key);
        $this->dispatch('cart-updated');
    }

    /** Fields trimmed before they are checked, kept and saved. */
    private const array TRIMMED = ['firstName', 'lastName', 'email', 'phone', 'billingAddress', 'billingUnit', 'billingCity', 'billingPostalCode'];

    /** Checks each field as soon as the buyer leaves it (the robot check waits for the submit). */
    public function updated(string $property): void
    {
        if ($property === 'turnstileToken' || ! array_key_exists($property, $this->rules())) {
            return;
        }

        if (in_array($property, self::TRIMMED, true)) {
            $this->{$property} = trim($this->{$property});
        }

        if ($property === 'billingPostalCode') {
            $this->billingPostalCode = Text::postalCode($this->billingPostalCode) ?? '';
        }

        if (in_array($property, CheckoutProgress::FIELDS, true)) {
            $this->saveProgress();
        }

        $this->validateOnly($property);

        if ($property === 'participant') {
            Cart::for($this->campaign)->chooseParticipant($this->participant);
        }
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:100', new PersonName],
            'lastName' => ['required', 'string', 'max:100', new PersonName],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:190'],
            'phone' => ['required', 'string', 'max:30', new PhoneNumber],
            'billingAddress' => ['required', 'string', 'max:190'],
            'billingUnit' => ['nullable', 'string', 'max:50'],
            'billingCity' => ['required', 'string', 'max:100'],
            'billingProvince' => ['required', Rule::enum(Province::class)],
            'billingPostalCode' => ['required', 'string', new PostalCode],
            'pickupDate' => ['required', 'date_format:Y-m-d', 'in:'.$this->pickupDates()->keys()->implode(',')],
            'participant' => [Cart::for($this->campaign)->participantChoices()->isEmpty() ? 'nullable' : 'required', 'string', 'in:'.Cart::for($this->campaign)->participantChoices()->keys()->implode(',')],
            'turnstileToken' => ['required', new Turnstile(request()->ip())],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'pickupDate.required' => __('Choose a pickup day.'),
            'pickupDate.in' => __('Choose a day within the pickup period.'),
            'pickupDate.date_format' => __('Choose a day within the pickup period.'),
            'turnstileToken.required' => __('Please confirm you are not a robot.'),
            'participant.required' => __('Choose who you are supporting.'),
            'participant.in' => __('Choose who you are supporting.'),
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'firstName' => __('first name'),
            'lastName' => __('last name'),
            'email' => __('email'),
            'phone' => __('phone'),
            'billingAddress' => __('address'),
            'billingUnit' => __('apartment or unit'),
            'billingCity' => __('city'),
            'billingProvince' => __('province'),
            'billingPostalCode' => __('postal code'),
            'pickupDate' => __('pickup date'),
            'participant' => __('participant'),
        ];
    }

    /**
     * Step 2 → 3: the buyer's details check out, so the card form opens. No
     * order yet: it waits for the robot check and the Pay button.
     */
    public function continueToPayment(): void
    {
        if (! $this->checkBuyer()) {
            return;
        }

        $this->ensureOneCampaign();
        Cart::for($this->campaign)->chooseParticipant($this->participant ?: null);

        // When the store has no payment keys this fails and the buyer gets the error page.
        $this->publishableKey = app(PaymentConnectors::class)->forStore($this->campaign->store)->publishableKey();
        $this->payAmount = Cart::for($this->campaign)->totalCents();
        $this->step = 3;
        $this->saveProgress();
    }

    /**
     * Pay pressed: checks the details again, then the robot check, then
     * creates the pending order and its Stripe payment. The page's script
     * confirms the card with what this returns; null when something failed
     * (the errors show on the page).
     *
     * @return array{clientSecret: string, returnUrl: string}|null
     */
    public function placeOrder(): ?array
    {
        if (! $this->checkBuyer()) {
            return null;
        }

        $cart = Cart::for($this->campaign);
        $this->ensureOneCampaign();

        // The cart changed in another tab since the card form opened: back to the details.
        if ($this->payAmount !== null && $cart->totalCents() !== $this->payAmount) {
            $this->goToStep(2);

            throw ValidationException::withMessages(['cart' => __('Your cart changed. Check your order, then continue to payment again.')]);
        }

        // The robot check last, as it spends the token: the widget hands out a new one.
        try {
            $this->validateOnly('turnstileToken');
        } finally {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');
        }

        $cart->chooseParticipant($this->participant ?: null);

        $order = PlaceOrder::run($this->campaign, $cart, [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'phone' => $this->phone,
            'billing_address' => $this->billingAddress,
            'billing_unit' => $this->billingUnit,
            'billing_city' => $this->billingCity,
            'billing_province' => $this->billingProvince,
            'billing_postal_code' => $this->billingPostalCode,
            'pickup_date' => $this->pickupDate,
            'participant_id' => $cart->participantId(),
        ], app()->getLocale());

        // When the store has no payment keys or Stripe refuses, this fails
        // and the buyer gets the error page; the order just stays pending.
        $payment = StartPayment::run($order);

        $this->orderId = $order->id;
        $this->clientSecret = $payment['client_secret'];
        $this->publishableKey = $payment['publishable_key'];
        $this->step = 3;
        $this->saveProgress();

        return ['clientSecret' => $payment['client_secret'], 'returnUrl' => $order->confirmationUrl()];
    }

    /**
     * Trims and checks the buyer's fields (not the robot check, whose token
     * a mistake there shouldn't spend). False when the campaign has closed.
     *
     * @throws ValidationException back on the step with the mistake
     */
    private function checkBuyer(): bool
    {
        foreach (self::TRIMMED as $field) {
            $this->{$field} = trim($this->{$field});
        }

        if ($this->campaign->currentStatus() !== CampaignStatus::Open) {
            $this->redirect(Storefront::route('campaign'));

            return false;
        }

        try {
            $this->validate(Arr::except($this->rules(), 'turnstileToken'));
        } catch (ValidationException $exception) {
            $this->goToStep(array_key_exists('pickupDate', $exception->errors()) ? 1 : 2);

            throw $exception;
        }

        return true;
    }

    /** One order supports one campaign: products of another campaign must go first. */
    private function ensureOneCampaign(): void
    {
        if (Cart::for($this->campaign)->otherCampaign() !== null) {
            throw ValidationException::withMessages(['cart' => __('Your cart holds products for another campaign')]);
        }
    }

    /**
     * Every day of the pickup period, keyed by date ("2027-02-14" => "Sunday, February 14").
     *
     * @return Collection<string, string>
     */
    public function pickupDates(): Collection
    {
        $format = app()->getLocale() === 'fr' ? 'l j F' : 'l, F j';

        return collect(CarbonPeriod::create($this->campaign->pickup_starts_on, $this->campaign->pickup_ends_on))
            ->mapWithKeys(fn ($date): array => [$date->toDateString() => ucfirst($date->translatedFormat($format))]);
    }

    public function render(): View
    {
        $cart = Cart::for($this->campaign);

        $order = $this->orderId === null ? null : Order::query()->where('campaign_id', $this->campaign->id)->find($this->orderId);

        return view('livewire.storefront.checkout-page', [
            'order' => $order,
            'cart' => $cart,
            'lines' => $cart->lines(),
            'dates' => $this->pickupDates(),
            'participants' => $cart->participantChoices(),
            'provinces' => collect(Province::cases())->mapWithKeys(fn (Province $province): array => [$province->value => $province->getLabel()]),
            'mapsKey' => config('services.google.maps_browser_key'),
        ])->title(__('Checkout').' · '.$this->campaign->organization->name);
    }
}
