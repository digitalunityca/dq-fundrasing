@php
    use App\Support\Money;
    $input = 'field-input';
    $label = 'field-label';
    $error = 'field-error';
    $required = '<span class="text-brick" aria-hidden="true">*</span>';
    $primary = 'btn-primary';
    $policy = \App\Models\Page::policy();
    $steps = [1 => __('Pickup day'), 2 => __('Your details'), 3 => __('Payment')];
    $check = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    $lock = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
    $chevron = '<svg class="size-[18px] shrink-0 transition-transform" x-bind:class="open && \'rotate-180\'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    $section = 'rounded-card bg-white p-5 sm:p-6';
    $stepBadge = fn (int $number) => match (true) {
        $number < $step => 'bg-success text-white',
        $number === $step => 'bg-ink text-white',
        default => 'border-[1.5px] border-line text-muted',
    };
@endphp
<div>
    <a href="{{ \App\Support\Storefront::route('campaign') }}" class="-ml-1 inline-flex min-h-11 items-center gap-1.5 px-1 text-[15px] font-semibold hover:text-brick">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>{{ __('Keep shopping') }}
    </a>
    <h1 class="mt-1 font-display text-display-sm font-semibold sm:text-[2.75rem] sm:leading-[1.05]">{{ __('Checkout') }}</h1>

    @if ($lines->isEmpty() && ! $order)
        <div class="mt-6 rounded-panel bg-white px-6 py-12 text-center">
            <p class="text-ink-soft">{{ __('Your cart is empty. Pick a cake to get started.') }}</p>
            <a href="{{ \App\Support\Storefront::route('campaign') }}" class="btn-primary mt-5">{{ __('See the cakes') }}</a>
        </div>
    @else
        {{-- Stepper --}}
        <ol class="mt-5 flex items-center gap-2 rounded-card bg-white px-4 py-3 text-sm sm:gap-3 sm:px-5" aria-label="{{ __('Checkout steps') }}">
            @foreach ($steps as $number => $stepLabel)
                <li class="flex min-w-0 items-center gap-2 sm:flex-1" @if ($number === $step) aria-current="step" @endif>
                    <span class="flex size-[30px] shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $stepBadge($number) }}">{!! $number < $step ? $check : $number !!}</span>
                    <span @class(['truncate', 'font-bold' => $number === $step, 'font-semibold max-sm:sr-only' => $number < $step, 'text-muted max-sm:sr-only' => $number > $step])>{{ $stepLabel }}</span>
                    @if (! $loop->last)
                        <span class="h-px w-5 shrink-0 bg-line sm:ml-auto sm:w-auto sm:flex-1" aria-hidden="true"></span>
                    @endif
                </li>
            @endforeach
        </ol>

        <div class="mt-4 grid gap-6 lg:mt-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-8">
            {{-- Summary: folded to one sticky line on phones, a sticky column on desktop --}}
            <aside class="sticky top-[68px] z-20 lg:order-last lg:top-24 lg:self-start" x-data="{ open: false, wide: window.matchMedia('(min-width: 1024px)').matches }" x-on:resize.window="wide = window.matchMedia('(min-width: 1024px)').matches">
                <div class="rounded-card bg-white max-lg:shadow-[0_12px_32px_rgb(30_30_44/0.10)] lg:p-[22px]">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="order-summary" class="flex min-h-15 w-full items-center gap-2.5 px-4 text-left text-[15px] lg:hidden">
                        <b class="flex-1">{{ __('Your order') }} · {{ trans_choice(':count item|:count items', $cart->itemCount(), ['count' => $cart->itemCount()]) }}</b>
                        <b class="[font-variant-numeric:tabular-nums]">{{ Money::format($cart->totalCents()) }}</b>
                        {!! $chevron !!}
                    </button>
                    <div class="hidden lg:block">
                        <h2 class="flex items-center gap-2 font-display text-[26px] font-semibold leading-tight">@if ($step === 3) {!! $lock !!} @endif {{ __('Your order') }}</h2>
                    </div>
                    <div id="order-summary" x-show="open || wide" x-cloak class="max-lg:max-h-[55vh] max-lg:overflow-y-auto max-lg:border-t max-lg:border-line max-lg:px-4 max-lg:pb-4">
                    <p class="mt-1 text-[13px] text-muted max-lg:pt-3">{{ __('For :organization', ['organization' => $campaign->organization->name]) }}@if ($participant !== '' && $participant !== \App\Support\Cart::GENERAL && $participants->has($participant)) · {{ $participants->get($participant) }}@endif</p>

                    <ul class="mt-3 border-t border-line">
                        @foreach ($lines as $line)
                            <li wire:key="line-{{ $line->key }}" class="border-b border-line py-3">
                                <div class="flex justify-between gap-3">
                                    <span>
                                        <b class="text-[15px]">@if ($step === 3){{ $line->quantity }} × @endif{{ $line->campaignDesign->design->localized('name') }}</b>
                                        <span class="block text-[13px] text-muted">{{ collect([$line->size->localized('name'), $line->flavour?->localized('name')])->filter()->implode(' · ') }}</span>
                                    </span>
                                    <b class="text-[15px] [font-variant-numeric:tabular-nums]">{{ Money::format($line->totalCents()) }}</b>
                                </div>
                                @if ($step < 3)
                                    <div class="mt-2 flex items-center gap-2.5">
                                        <div class="flex h-10 items-center rounded-[10px] bg-surface">
                                            <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity - 1 }})" class="flex size-10 items-center justify-center text-lg" aria-label="{{ __('Fewer') }}">−</button>
                                            <span class="min-w-[18px] text-center text-sm font-bold [font-variant-numeric:tabular-nums]">{{ $line->quantity }}</span>
                                            <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity + 1 }})" class="flex size-10 items-center justify-center text-lg" aria-label="{{ __('More') }}">+</button>
                                        </div>
                                        <button type="button" wire:click="remove('{{ $line->key }}')" class="min-h-10 px-1 text-[13px] text-muted underline underline-offset-3 hover:text-ink">{{ __('Remove') }}</button>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-3 grid grid-cols-[1fr_auto] gap-1.5 text-sm [font-variant-numeric:tabular-nums]">
                        <dt class="text-muted">{{ __('Subtotal') }}</dt><dd class="text-right">{{ Money::format($cart->subtotalCents()) }}</dd>
                        @forelse ($cart->taxLines() as $taxLine)
                            <dt class="text-muted">{{ $taxLine->label() }}</dt><dd class="text-right">{{ Money::format($taxLine->amountCents) }}</dd>
                        @empty
                            <dt class="text-muted">{{ __('Taxes') }}</dt><dd class="text-right">{{ Money::format(0) }}</dd>
                        @endforelse
                        <dt class="mt-1 border-t border-line pt-2.5 text-[17px] font-bold">{{ __('Total') }}</dt><dd class="mt-1 border-t border-line pt-2.5 text-right text-[17px] font-bold">{{ Money::format($cart->totalCents()) }}</dd>
                    </dl>

                    </div>

                    <div class="mt-4 hidden flex-col gap-2 border-t border-line pt-3 text-[13px] leading-relaxed text-ink-soft lg:flex">
                        <p class="flex items-center gap-2">{!! $lock !!} {{ __('Secure payment by Stripe') }}</p>
                        <p>
                            <strong class="text-ink">{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                            @if ($policy)<a href="{{ $policy->url() }}" class="font-semibold text-brick underline underline-offset-3" target="_blank">{{ $policy->localized('title') }}</a>@endif
                        </p>
                    </div>
                </div>
            </aside>

            <div class="space-y-3">
                {{-- 1. Pickup day --}}
                <section class="{{ $section }}" aria-labelledby="step-1-heading">
                    <div class="flex items-center gap-3">
                        @if ($step > 1)
                            <span class="flex size-[26px] shrink-0 items-center justify-center rounded-full bg-success text-white">{!! $check !!}</span>
                        @endif
                        <h2 id="step-1-heading" class="flex-1 text-lg font-bold">{{ __('Pickup day') }} @if ($step === 1) {!! $required !!} @endif</h2>
                        @if ($step > 1)
                            <button type="button" wire:click="goToStep(1)" class="link-brick -my-2 shrink-0 px-1 text-sm">{{ __('Edit') }}</button>
                        @endif
                    </div>
                    @if ($step === 1)
                        <p class="mt-1 text-sm text-ink-soft">{{ __('At :store, :address, during opening hours.', ['store' => $campaign->store->name, 'address' => $campaign->store->full_address]) }}</p>
                        <div class="mt-4 grid gap-2 sm:grid-cols-3" role="radiogroup" aria-labelledby="step-1-heading" aria-required="true">
                            @foreach ($dates as $value => $dateLabel)
                                <label wire:key="date-{{ $value }}">
                                    <input type="radio" wire:model.live="pickupDate" value="{{ $value }}" class="peer sr-only">
                                    <span class="chip min-h-12 rounded-btn px-3 text-center text-sm">{{ $dateLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('pickupDate') <p class="{{ $error }} mt-2" role="alert">{{ $message }}</p> @enderror
                        <button type="button" wire:click="choosePickupDate" class="{{ $primary }} mt-5 w-full sm:w-auto sm:px-8">{{ __('Continue') }}</button>
                    @else
                        <p class="mt-1 text-sm sm:pl-[38px]">{{ $dates[$pickupDate] ?? $pickupDate }} · {{ $campaign->store->name }}</p>
                    @endif
                </section>

                {{-- 2. Details --}}
                <section @class([$section, 'text-muted' => $step < 2]) aria-labelledby="step-2-heading">
                    <div class="flex items-center gap-3">
                        @if ($step > 2)
                            <span class="flex size-[26px] shrink-0 items-center justify-center rounded-full bg-success text-white">{!! $check !!}</span>
                        @endif
                        <h2 id="step-2-heading" class="flex-1 text-lg font-bold">{{ __('Your details') }}</h2>
                        @if ($step > 2)
                            <button type="button" wire:click="goToStep(2)" class="link-brick -my-2 shrink-0 px-1 text-sm">{{ __('Edit') }}</button>
                        @endif
                    </div>
                    @if ($step === 2)
                        <form wire:submit="continueToPayment" novalidate>
                            <p class="mt-1 text-sm text-ink-soft">{{ __('We send the confirmation by email. Your details are only used for this order.') }}</p>
                            <p class="mt-1 text-[13px] text-muted">{!! $required !!} {{ __('Required') }}</p>
                            <div class="mt-5 grid gap-x-4 gap-y-5 sm:grid-cols-2">
                                @foreach ([
                                    ['firstName', __('First name'), 'text', 'given-name', '', ''],
                                    ['lastName', __('Last name'), 'text', 'family-name', '', ''],
                                    ['email', __('Email'), 'email', 'email', __('name@example.com'), ''],
                                    ['phone', __('Phone'), 'tel', 'tel', '(514) 555-0123', '(999) 999-9999'],
                                ] as [$field, $fieldLabel, $type, $autocomplete, $placeholder, $mask])
                                    <div wire:key="field-{{ $field }}">
                                        <label for="{{ $field }}" class="{{ $label }}">{{ $fieldLabel }} {!! $required !!}</label>
                                        <input id="{{ $field }}" type="{{ $type }}" wire:model.live.blur="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                               @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                                               @if ($mask) x-mask="{{ $mask }}" inputmode="tel" @endif
                                               required aria-required="true"
                                               @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror class="{{ $input }}">
                                        @if ($field === 'phone' && ! $errors->has('phone'))
                                            <span class="mt-1.5 block text-[13px] text-muted">{{ __('10 digits, e.g. (514) 555-0123') }}</span>
                                        @endif
                                        @error($field) <span id="{{ $field }}-error" class="{{ $error }}">{{ $message }}</span> @enderror
                                    </div>
                                @endforeach
                            </div>

                            {{-- Billing address: Google's search fills the fields below, which stay editable. --}}
                            <fieldset class="mt-6 border-t border-line pt-5">
                                <legend class="sr-only">{{ __('Billing address') }}</legend>
                                <p class="text-base font-bold" aria-hidden="true">{{ __('Billing address') }}</p>
                                @if ($mapsKey)
                                    <div class="mt-3" wire:key="address-search" wire:ignore
                                         x-data="addressSearch(@js(['key' => $mapsKey, 'locale' => app()->getLocale(), 'placeholder' => __('Start typing your address…'), 'label' => __('Find your address')]))">
                                        <p class="{{ $label }}" aria-hidden="true">{{ __('Find your address') }}</p>
                                        <div x-ref="search" class="dq-address-search mt-1.5"></div>
                                        <span class="mt-1.5 block text-[13px] text-muted">{{ __('Pick it from the list to fill the fields below, or type it in yourself.') }}</span>
                                    </div>
                                @endif
                                <div class="mt-5 grid gap-x-4 gap-y-5 sm:grid-cols-6">
                                    @foreach ([
                                        ['billingAddress', __('Address'), 'address-line1', 'sm:col-span-4', true],
                                        ['billingUnit', __('Apartment, unit'), 'address-line2', 'sm:col-span-2', false],
                                        ['billingCity', __('City'), 'address-level2', 'sm:col-span-2', true],
                                        ['billingProvince', __('Province'), 'address-level1', 'sm:col-span-2', true],
                                        ['billingPostalCode', __('Postal code'), 'postal-code', 'sm:col-span-2', true],
                                    ] as [$field, $fieldLabel, $autocomplete, $span, $isRequired])
                                        <div wire:key="field-{{ $field }}" class="{{ $span }}">
                                            <label for="{{ $field }}" class="{{ $label }}">{{ $fieldLabel }} @if ($isRequired){!! $required !!}@else<span class="font-normal text-muted">({{ __('optional') }})</span>@endif</label>
                                            @if ($field === 'billingProvince')
                                                <select id="{{ $field }}" wire:model.live="{{ $field }}" autocomplete="{{ $autocomplete }}" required aria-required="true"
                                                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror class="{{ $input }}">
                                                    @foreach ($provinces as $value => $provinceName)
                                                        <option value="{{ $value }}" wire:key="province-{{ $value }}">{{ $provinceName }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="{{ $field }}" type="text" wire:model.live.blur="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                                       @if ($field === 'billingPostalCode') placeholder="H7S 1Y9" maxlength="7" class="{{ $input }} uppercase" @else class="{{ $input }}" @endif
                                                       @if ($isRequired) required aria-required="true" @endif
                                                       @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                            @endif
                                            @error($field) <span id="{{ $field }}-error" class="{{ $error }}">{{ $message }}</span> @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>

                            @if ($participants->count() > 1)
                            <div class="mt-6 border-t border-line pt-5">
                                <label for="participant" class="{{ $label }}">{{ __('Who are you supporting?') }} {!! $required !!}</label>
                                <p class="mt-0.5 text-[13px] text-muted">{{ __('The sale is credited to this person in the campaign.') }}</p>
                                <select id="participant" wire:model.live="participant" required aria-required="true"
                                        @error('participant') aria-invalid="true" aria-describedby="participant-error" @enderror class="{{ $input }} sm:max-w-sm">
                                    <option value="" disabled>{{ __('Choose…') }}</option>
                                    @foreach ($participants as $value => $participantName)
                                        <option value="{{ $value }}" wire:key="participant-{{ $value }}">{{ $participantName }}</option>
                                    @endforeach
                                </select>
                                @error('participant') <span id="participant-error" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            @endif

                            @error('cart') <p class="{{ $error }} mt-4" role="alert">{{ $message }}</p> @enderror
                            <button type="submit" class="{{ $primary }} mt-6 w-full sm:w-auto sm:px-8" wire:loading.attr="aria-busy" wire:target="continueToPayment">
                                <span wire:loading.remove wire:target="continueToPayment">{{ __('Continue to payment') }}</span>
                                <span wire:loading wire:target="continueToPayment" class="inline-flex items-center gap-2.5"><span class="size-[18px] animate-dqspin rounded-full border-[2.5px] border-ink/25 border-t-ink"></span>{{ __('One moment…') }}</span>
                            </button>
                        </form>
                    @elseif ($step > 2)
                        <p class="mt-1 text-sm sm:pl-[38px]">{{ $firstName }} {{ $lastName }} · {{ $email }} · {{ $phone }}</p>
                        @if ($billingAddress !== '')
                            <p class="mt-1 text-sm text-ink-soft sm:pl-[38px]">{{ collect([collect([$billingAddress, $billingUnit])->filter()->implode(', '), collect([$billingCity, trim($billingProvince.' '.$billingPostalCode)])->filter()->implode(' ')])->filter()->implode(', ') }}</p>
                        @endif
                        @if ($participant !== '' && $participant !== \App\Support\Cart::GENERAL && $participants->has($participant))
                            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-success-bg px-3 py-1 text-sm font-bold text-success sm:ml-[38px]">{!! $check !!} {{ __('You are supporting :name', ['name' => $participants->get($participant)]) }}</p>
                        @endif
                    @endif
                </section>

                {{-- 3. Card --}}
                <section @class([$section, 'text-muted' => $step < 3]) aria-labelledby="step-3-heading">
                    <h2 id="step-3-heading" class="text-lg font-bold">{{ __('Payment') }}</h2>
                    @if ($step === 3)
                        {{-- wire:ignore.self: Livewire updates the errors inside, never the Alpine config. --}}
                        <div wire:key="payment" wire:ignore.self
                             x-data="stripePayment(@js([
                                 'publishableKey' => $publishableKey,
                                 // Set when the buyer comes back to an order already waiting for its card.
                                 'clientSecret' => $clientSecret,
                                 'returnUrl' => $order?->confirmationUrl(),
                                 'amount' => $order?->total_cents ?? $cart->totalCents(),
                                 'currency' => strtolower((string) config('platform.currency')),
                                 'locale' => app()->getLocale(),
                                 'billingDetails' => [
                                     'name' => trim($firstName.' '.$lastName),
                                     'email' => $email,
                                     'phone' => '+1'.preg_replace('/\D/', '', $phone),
                                     'address' => array_filter([
                                         'line1' => $billingAddress,
                                         'line2' => $billingUnit,
                                         'city' => $billingCity,
                                         'state' => $billingProvince,
                                         'postal_code' => $billingPostalCode,
                                     ]) + ['country' => 'CA'],
                                 ],
                                 'failed' => __('The payment did not go through. Check your details or try another card.'),
                             ]))">
                            <p class="mt-1 flex items-center gap-2 text-sm text-ink-soft">{!! $lock !!} {{ __('Secure payment by Stripe: card, Apple Pay or Google Pay.') }}</p>
                            <div x-show="! ready" class="mt-5 flex items-center gap-3 text-sm text-muted">
                                <span class="size-[18px] animate-dqspin rounded-full border-[2.5px] border-orange/30 border-t-orange-press"></span> {{ __('Loading the payment form…') }}
                            </div>
                            <div x-ref="element" class="mt-5" wire:ignore></div>

                            {{-- The robot check, last before Pay; not needed once the order exists. --}}
                            @if (! $clientSecret)
                                <div class="mt-5" wire:key="turnstile" wire:ignore
                                     x-data="{ id: null, render() { if (this.id !== null || ! window.turnstile) { return; } this.id = turnstile.render(this.$refs.widget, { sitekey: @js(config('services.turnstile.site_key')), language: @js(app()->getLocale()), callback: (token) => this.$wire.turnstileToken = token, 'expired-callback': () => this.$wire.turnstileToken = '' }); } }"
                                     x-init="render(); window.addEventListener('turnstile-ready', () => render(), { once: true })"
                                     x-on:turnstile-reset.window="id !== null && turnstile.reset(id)">
                                    <div x-ref="widget"></div>
                                </div>
                            @endif
                            @error('turnstileToken') <p class="{{ $error }} mt-3" role="alert">{{ $message }}</p> @enderror
                            @error('cart') <p class="{{ $error }} mt-3" role="alert">{{ $message }}</p> @enderror

                            <p x-show="error" x-text="error" x-cloak role="alert" class="mt-4 rounded-card border border-error-line bg-error-bg px-4 py-3 text-sm font-semibold text-error"></p>
                            <button type="button" x-on:click="pay()" x-bind:disabled="busy || ! ready" x-bind:aria-busy="busy" class="{{ $primary }} mt-5 min-h-13 w-full text-base">
                                <span x-show="! busy">{{ __('Pay :amount', ['amount' => Money::format($order?->total_cents ?? $cart->totalCents())]) }}</span>
                                <span x-show="busy" x-cloak class="inline-flex items-center gap-2.5"><span class="size-[18px] animate-dqspin rounded-full border-[2.5px] border-ink/25 border-t-ink"></span>{{ __('One moment…') }}</span>
                            </button>
                        </div>
                    @else
                        <p class="mt-1 text-sm">{{ __('The card form opens once your details are entered.') }}</p>
                    @endif
                </section>

                <div class="space-y-2 px-1 pt-2 text-[13px] leading-relaxed text-ink-soft lg:hidden">
                    <p class="flex items-center gap-2 font-semibold text-ink">{!! $lock !!} {{ __('Secure payment by Stripe') }}</p>
                    <p>
                        <strong class="text-ink">{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        @if ($policy)<a href="{{ $policy->url() }}" class="font-semibold text-brick underline underline-offset-3" target="_blank">{{ $policy->localized('title') }}</a>@endif
                    </p>
                </div>
            </div>
        </div>
    @endif
</div>

@push('head')
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        // Google's address search (Places API, new): picking a suggestion fills the billing fields, which stay editable.
        window.addressSearch = (config) => ({
            async init() {
                if (! window.google?.maps?.importLibrary) {
                    ((g) => { var h, a, k, p = 'The Google Maps JavaScript API', c = 'google', l = 'importLibrary', q = '__ib__', m = document, b = window; b = b[c] || (b[c] = {}); var d = b.maps || (b.maps = {}), r = new Set(), e = new URLSearchParams(), u = () => h || (h = new Promise(async (f, n) => { await (a = m.createElement('script')); e.set('libraries', [...r] + ''); for (k in g) e.set(k.replace(/[A-Z]/g, (t) => '_' + t[0].toLowerCase()), g[k]); e.set('callback', c + '.maps.' + q); a.src = `https://maps.${c}apis.com/maps/api/js?` + e; d[q] = f; a.onerror = () => (h = n(Error(p + ' could not load.'))); a.nonce = m.querySelector('script[nonce]')?.nonce || ''; m.head.append(a) })); d[l] ? console.warn(p + ' only loads once. Ignoring:', g) : (d[l] = (f, ...n) => r.add(f) && u().then(() => d[l](f, ...n))) })({ key: config.key, v: 'weekly', language: config.locale, region: 'CA' })
                }

                let PlaceAutocompleteElement
                try {
                    ({ PlaceAutocompleteElement } = await google.maps.importLibrary('places'))
                } catch (error) {
                    // No search without Google: the fields below still work by hand.
                    this.$el.hidden = true

                    return
                }

                const search = new PlaceAutocompleteElement({ includedRegionCodes: ['ca'] })
                search.setAttribute('aria-label', config.label)
                search.setAttribute('placeholder', config.placeholder)
                this.$refs.search.appendChild(search)

                search.addEventListener('gmp-select', async ({ placePrediction }) => {
                    const place = placePrediction.toPlace()
                    await place.fetchFields({ fields: ['addressComponents'] })

                    const part = (type, short = false) => {
                        const component = place.addressComponents.find((c) => c.types.includes(type))

                        return component ? (short ? component.shortText : component.longText) : ''
                    }

                    this.$wire.$set('billingAddress', [part('street_number'), part('route')].filter(Boolean).join(' '), false)
                    this.$wire.$set('billingUnit', part('subpremise'), false)
                    this.$wire.$set('billingCity', part('locality') || part('sublocality') || part('administrative_area_level_3'), false)
                    this.$wire.$set('billingPostalCode', part('postal_code'), false)
                    this.$wire.$set('billingProvince', part('administrative_area_level_1', true))
                })
            },
        })

        // Stripe's Payment Element in the storefront's look. It opens before the order exists
        // (Stripe's deferred intent flow): Pay checks the card form, asks the server to pass the
        // robot check and create the order with its PaymentIntent, then confirms the card.
        // Coming back to an order already waiting for its card, it opens on that PaymentIntent.
        window.stripePayment = (config) => ({
            ready: false,
            busy: false,
            error: null,
            stripe: null,
            elements: null,
            deferred: ! config.clientSecret,
            clientSecret: config.clientSecret,
            returnUrl: config.returnUrl,
            init() {
                this.stripe = Stripe(config.publishableKey, { locale: config.locale });
                const look = {
                    locale: config.locale,
                    fonts: [{ cssSrc: 'https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700' }],
                    appearance: {
                        theme: 'stripe',
                        variables: {
                            colorPrimary: '#1E1E2C',
                            colorText: '#1E1E2C',
                            colorDanger: '#B42318',
                            fontFamily: '"Plus Jakarta Sans", system-ui, sans-serif',
                            borderRadius: '12px',
                            spacingUnit: '4px',
                        },
                        rules: { '.Input': { borderColor: '#E6E6EC', borderWidth: '1.5px' }, '.Input:focus': { borderColor: '#1E1E2C', boxShadow: '0 0 0 4px #FDEBDD' } },
                    },
                };
                this.elements = this.stripe.elements(this.deferred
                    ? { ...look, mode: 'payment', amount: config.amount, currency: config.currency }
                    : { ...look, clientSecret: config.clientSecret });
                // The buyer already gave these in step 2: Stripe (and Link) shouldn't ask again.
                const element = this.elements.create('payment', { layout: 'tabs', defaultValues: { billingDetails: config.billingDetails } });
                element.on('ready', () => { this.ready = true; });
                element.mount(this.$refs.element);
            },
            async pay() {
                this.busy = true;
                this.error = null;

                if (this.deferred) {
                    // The card form shows its own mistakes.
                    const { error: formError } = await this.elements.submit();
                    if (formError) {
                        this.busy = false;
                        return;
                    }
                }

                if (! this.clientSecret) {
                    let order = null;
                    try {
                        order = await this.$wire.placeOrder();
                    } catch (exception) {
                        order = null;
                    }
                    // The robot check or the details failed: Livewire shows why.
                    if (! order) {
                        this.busy = false;
                        return;
                    }
                    this.clientSecret = order.clientSecret;
                    this.returnUrl = order.returnUrl;
                }

                const { error, paymentIntent } = await this.stripe.confirmPayment({
                    elements: this.elements,
                    ...(this.deferred ? { clientSecret: this.clientSecret } : {}),
                    confirmParams: { return_url: this.returnUrl },
                    redirect: 'if_required',
                });
                if (error) {
                    this.error = error.type === 'card_error' || error.type === 'validation_error' ? error.message : config.failed;
                    this.busy = false;
                    return;
                }
                window.location.href = this.returnUrl + '&payment_intent=' + encodeURIComponent(paymentIntent.id);
            },
        });
    </script>
    <script>window.onTurnstileLoad = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad" async defer></script>
@endpush
