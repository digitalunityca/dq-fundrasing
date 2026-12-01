<?php

namespace App\Livewire\Storefront;

use App\Actions\Storefront\PlaceOrder;
use App\Actions\Storefront\StartPayment;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Rules\Turnstile;
use App\Support\Cart;
use App\Support\Storefront;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Guest checkout in three steps on one page: 1. pickup day, 2. buyer
 * details, the participant supported (when the campaign has any) and
 * Turnstile, which create the pending
 * order, 3. card details in Stripe's Payment Element.
 */
#[Layout('storefront.layout')]
class CheckoutPage extends Component
{
    public Campaign $campaign;

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $pickupDate = '';

    /** The participant's id, or Cart::GENERAL; prefilled from the campaign page, asked only when the campaign has participants. */
    public string $participant = '';

    public string $turnstileToken = '';

    /** The open step: 1 pickup day, 2 details, 3 payment (only once the order exists). */
    #[Locked]
    public int $step = 1;

    /** Set once the order is created and the buyer is on the payment step. */
    #[Locked]
    public ?int $orderId = null;

    #[Locked]
    public ?string $clientSecret = null;

    #[Locked]
    public ?string $publishableKey = null;

    public function mount(Campaign $campaign): void
    {
        $this->campaign = $campaign;

        if ($campaign->currentStatus() !== CampaignStatus::Open) {
            $this->redirect(Storefront::route('campaign'));

            return;
        }

        $this->participant = Cart::for($campaign)->participantChoice() ?? '';

        if ($this->pickupDates()->count() === 1) {
            $this->pickupDate = $this->pickupDates()->keys()->first();
        }
    }

    /** Step 1 → 2 once a day of the pickup period is picked. */
    public function choosePickupDate(): void
    {
        $this->validateOnly('pickupDate');
        $this->step = 2;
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
        $this->step = $step;
    }

    public function updateQuantity(string $key, int $quantity): void
    {
        if ($this->orderId !== null) {
            return;
        }

        Cart::for($this->campaign)->update($key, $quantity);
        $this->dispatch('cart-updated');
    }

    public function remove(string $key): void
    {
        if ($this->orderId !== null) {
            return;
        }

        Cart::for($this->campaign)->remove($key);
        $this->dispatch('cart-updated');
    }

    /** Checks each field as soon as the buyer leaves it (the robot check waits for the submit). */
    public function updated(string $property): void
    {
        if ($property === 'turnstileToken' || ! array_key_exists($property, $this->rules())) {
            return;
        }

        if (in_array($property, ['firstName', 'lastName', 'email', 'phone'], true)) {
            $this->{$property} = trim($this->{$property});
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
            'pickupDate' => __('pickup date'),
            'participant' => __('participant'),
        ];
    }

    public function placeOrder(): void
    {
        foreach (['firstName', 'lastName', 'email', 'phone'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        if ($this->campaign->currentStatus() !== CampaignStatus::Open) {
            $this->redirect(Storefront::route('campaign'));

            return;
        }

        // The buyer's fields first: a mistake there keeps the robot check as it is.
        try {
            $this->validate(Arr::except($this->rules(), 'turnstileToken'));
        } catch (ValidationException $exception) {
            if (array_key_exists('pickupDate', $exception->errors())) {
                $this->step = 1;
            }

            throw $exception;
        }

        // Then the robot check, which spends the token: the widget hands out a new one.
        try {
            $this->validateOnly('turnstileToken');
        } finally {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');
        }

        $cart = Cart::for($this->campaign);

        // One order supports one campaign: products of another campaign must go first.
        if ($cart->otherCampaign() !== null) {
            throw ValidationException::withMessages(['cart' => __('Your cart holds products for another campaign')]);
        }

        $cart->chooseParticipant($this->participant ?: null);

        $order = PlaceOrder::run($this->campaign, $cart, [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'phone' => $this->phone,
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
        ])->title(__('Checkout').' · '.$this->campaign->organization->name);
    }
}
