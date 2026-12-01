@php
    use App\Support\Money;
    $input = 'mt-1 min-h-11 w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-base sm:text-sm ring-1 ring-line placeholder:text-muted/60 focus:ring-2 focus:ring-orange aria-invalid:ring-2 aria-invalid:ring-red-500';
    $label = 'block text-sm font-medium';
    $error = 'mt-1 block text-xs text-red-600';
    $required = '<span class="text-orange-deep" aria-hidden="true">*</span>';
    $primary = 'rounded-xl bg-orange px-5 py-3 text-sm font-semibold text-navy transition hover:bg-orange-light disabled:cursor-not-allowed disabled:opacity-40';
    $policy = \App\Models\Page::policy();
    $steps = [1 => __('Pickup day'), 2 => __('Your details'), 3 => __('Payment')];
@endphp
<div>
    <a href="{{ route('storefront.home') }}" class="text-sm text-muted hover:text-ink">← {{ __('Keep shopping') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('Checkout') }}</h1>

    @if ($lines->isEmpty() && ! $order)
        <div class="mt-6 rounded-3xl bg-white p-8 text-center">
            <p class="text-muted">{{ __('Your cart is empty. Pick a cake to get started.') }}</p>
            <a href="{{ route('storefront.home') }}" class="mt-4 inline-block rounded-xl bg-orange px-5 py-2.5 text-sm font-semibold text-navy hover:bg-orange-light">{{ __('See the cakes') }}</a>
        </div>
    @else
        {{-- Stepper --}}
        {{-- On phones the steps and the folded summary stay under the header while scrolling --}}
        <ol class="sticky top-16 z-20 -mx-4 mt-3 flex items-center gap-2 bg-surface/95 px-4 py-2 text-sm backdrop-blur sm:-mx-6 sm:px-6 lg:static lg:mx-0 lg:mt-5 lg:bg-transparent lg:p-0 lg:backdrop-blur-none" aria-label="{{ __('Checkout steps') }}">
            @foreach ($steps as $number => $stepLabel)
                <li class="flex items-center gap-2" @if ($number === $step) aria-current="step" @endif>
                    <span @class([
                        'flex size-7 items-center justify-center rounded-full text-xs font-bold',
                        'bg-navy text-white' => $number === $step,
                        'bg-orange text-navy' => $number < $step,
                        'bg-white text-muted ring-1 ring-line' => $number > $step,
                    ])>{{ $number < $step ? '✓' : $number }}</span>
                    <span @class(['font-semibold text-ink' => $number === $step, 'hidden text-muted sm:inline' => $number !== $step])>{{ $stepLabel }}</span>
                    @if (! $loop->last)
                        <span class="mx-1 h-px w-6 bg-line sm:w-10" aria-hidden="true"></span>
                    @endif
                </li>
            @endforeach
        </ol>

        <div class="mt-6 grid gap-8 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                {{-- 1. Pickup day --}}
                <section class="rounded-3xl bg-white p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-bold"><span class="text-orange-deep">1.</span> {{ __('Pickup day') }} @if ($step === 1) {!! $required !!} @endif</h2>
                        @if ($step > 1)
                            <button type="button" wire:click="goToStep(1)" class="-my-2 min-h-10 shrink-0 text-sm font-medium text-orange-deep underline-offset-2 hover:underline">{{ __('Edit') }}</button>
                        @endif
                    </div>
                    @if ($step === 1)
                        <p class="mt-1 text-sm text-muted">{{ __('At :store, :address, during opening hours.', ['store' => $campaign->store->name, 'address' => $campaign->store->full_address]) }}</p>
                        <div class="mt-4 grid gap-2 sm:grid-cols-3" role="radiogroup" aria-label="{{ __('Pickup day') }}" aria-required="true">
                            @foreach ($dates as $value => $dateLabel)
                                <label wire:key="date-{{ $value }}" class="cursor-pointer">
                                    <input type="radio" wire:model.live="pickupDate" value="{{ $value }}" class="peer sr-only">
                                    <span class="flex min-h-11 items-center justify-center rounded-xl px-3 text-center text-sm ring-1 ring-line transition peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange">{{ $dateLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('pickupDate') <p class="{{ $error }} mt-2">{{ $message }}</p> @enderror
                        <button type="button" wire:click="choosePickupDate" class="{{ $primary }} mt-5 w-full sm:w-auto">{{ __('Continue') }}</button>
                    @else
                        <p class="mt-1 text-sm">{{ $dates[$pickupDate] ?? $pickupDate }} · {{ $campaign->store->name }}</p>
                    @endif
                </section>

                {{-- 2. Details --}}
                <section @class(['rounded-3xl bg-white p-5 sm:p-6', 'opacity-60' => $step < 2])>
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-bold"><span class="text-orange-deep">2.</span> {{ __('Your details') }}</h2>
                        @if ($step > 2)
                            <button type="button" wire:click="goToStep(2)" class="shrink-0 text-sm font-medium text-orange-deep underline-offset-2 hover:underline">{{ __('Edit') }}</button>
                        @endif
                    </div>
                    @if ($step === 2)
                        <form wire:submit="placeOrder" novalidate>
                            <p class="mt-1 text-sm text-muted">{{ __('We send the confirmation by email. Your details are only used for this order.') }}</p>
                            <p class="mt-1 text-xs text-muted">{!! $required !!} {{ __('Required') }}</p>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                                            <span class="mt-1 block text-xs text-muted">{{ __('10 digits, e.g. (514) 555-0123') }}</span>
                                        @endif
                                        @error($field) <span id="{{ $field }}-error" class="{{ $error }}">{{ $message }}</span> @enderror
                                    </div>
                                @endforeach
                            </div>

                            @if ($studentFromReferral && $supportedCode)
                                <p class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">✓ {{ __('This sale is credited to student :code.', ['code' => $supportedCode]) }}</p>
                            @else
                            <div class="mt-6 border-t border-line pt-5">
                                <label for="studentCode" class="{{ $label }}">{{ __('Student code (optional)') }}</label>
                                <p class="text-xs text-muted">{{ __('The 6-character code on the student\'s card, so the sale is credited to them.') }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-3">
                                    <input id="studentCode" type="text" wire:model.live.debounce.400ms="studentCode" @error('studentCode') aria-invalid="true" @enderror maxlength="20" autocomplete="off" placeholder="K7M2QP" class="{{ $input }} mt-0 w-40 font-mono uppercase tracking-widest">
                                    @if ($supportedCode)
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm text-emerald-700">✓ {{ __('You are supporting student :code', ['code' => $supportedCode]) }}</span>
                                    @endif
                                </div>
                                @error('studentCode') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                            @endif

                            <div class="mt-6 lg:hidden" wire:key="turnstile-phone" wire:ignore
                                 x-data="{ id: null, render() { if (this.id !== null || ! this.$el.offsetParent || ! window.turnstile) { return; } this.id = turnstile.render(this.$refs.widget, { sitekey: @js(config('services.turnstile.site_key')), language: @js(app()->getLocale()), callback: (token) => this.$wire.turnstileToken = token, 'expired-callback': () => this.$wire.turnstileToken = '' }); } }"
                                 x-init="render(); window.addEventListener('turnstile-ready', () => render(), { once: true })"
                                 x-on:resize.window.debounce.200ms="render()"
                                 x-on:turnstile-reset.window="id !== null && turnstile.reset(id)">
                                <div x-ref="widget"></div>
                            </div>
                            @error('turnstileToken') <p class="{{ $error }} mt-4">{{ $message }}<span class="hidden lg:inline"> {{ __('The check is under your order summary.') }}</span></p> @enderror

                            <button type="submit" class="{{ $primary }} mt-5 w-full sm:w-auto">
                                <span wire:loading.remove wire:target="placeOrder">{{ __('Continue to payment') }}</span>
                                <span wire:loading wire:target="placeOrder">{{ __('One moment…') }}</span>
                            </button>
                        </form>
                    @elseif ($step > 2 && $order)
                        <p class="mt-1 text-sm">{{ $order->buyerName() }} · {{ $order->buyer_email }} · {{ $order->buyer_phone }}</p>
                        @if ($order->student_id)
                            <p class="mt-1 text-sm text-emerald-700">✓ {{ __('You are supporting student :code', ['code' => $order->student->code]) }}</p>
                        @endif
                    @endif
                </section>

                {{-- 3. Card --}}
                <section @class(['rounded-3xl bg-white p-5 sm:p-6', 'opacity-60' => $step < 3])>
                    <h2 class="text-lg font-bold"><span class="text-orange-deep">3.</span> {{ __('Payment') }}</h2>
                    @if ($step === 3 && $order)
                        <div wire:key="payment-{{ $order->id }}" wire:ignore
                             x-data="stripePayment(@js([
                                 'publishableKey' => $publishableKey,
                                 'clientSecret' => $clientSecret,
                                 'returnUrl' => $order->confirmationUrl(),
                                 'locale' => app()->getLocale(),
                                 'billingDetails' => [
                                     'name' => $order->buyerName(),
                                     'email' => $order->buyer_email,
                                     'phone' => '+1'.preg_replace('/\D/', '', $order->buyer_phone),
                                     'address' => ['country' => 'CA'],
                                 ],
                                 'failed' => __('The payment did not go through. Check your details or try another card.'),
                             ]))">
                            <p class="mt-1 flex items-center gap-1.5 text-sm text-muted"><svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg> {{ __('Secure payment by Stripe: card, Apple Pay or Google Pay.') }}</p>
                            <div x-show="! ready" class="mt-5 flex items-center gap-3 text-sm text-muted">
                                <span class="size-4 animate-spin rounded-full border-2 border-orange border-t-transparent"></span> {{ __('Loading the payment form…') }}
                            </div>
                            <div x-ref="element" class="mt-5"></div>
                            <p x-show="error" x-text="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700"></p>
                            <button type="button" x-on:click="pay()" x-bind:disabled="busy || ! ready" class="{{ $primary }} mt-5 w-full">
                                <span x-show="! busy">{{ __('Pay :amount', ['amount' => Money::format($order->total_cents)]) }}</span>
                                <span x-show="busy" x-cloak>{{ __('One moment…') }}</span>
                            </button>
                        </div>
                    @else
                        <p class="mt-1 text-sm text-muted">{{ __('The card form opens once your details are entered.') }}</p>
                    @endif
                </section>

                <div class="lg:hidden">
                    <p class="flex items-center justify-center gap-1.5 text-sm font-medium text-ink"><svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg> {{ __('Secure payment by Stripe') }}</p>
                    <p class="mt-3 rounded-xl bg-white px-3 py-2 text-center text-xs text-ink">
                        <strong>{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        @if ($policy)<a href="{{ $policy->url() }}" class="underline underline-offset-2 hover:text-orange-deep" target="_blank">{{ $policy->localized('title') }}</a>@endif
                    </p>
                </div>
            </div>

            {{-- Summary --}}
            <aside class="sticky top-[108px] z-10 order-first lg:top-24 lg:order-none lg:self-start" x-data="{ open: false, wide: window.matchMedia('(min-width: 1024px)').matches }" x-on:resize.window="wide = window.matchMedia('(min-width: 1024px)').matches">
                <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-line lg:p-6 lg:shadow-none lg:ring-0">
                    {{-- On phones the summary starts folded to one line with the total --}}
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex w-full items-center justify-between gap-3 text-left lg:hidden">
                        <span>
                            <span class="block text-base font-bold">{{ __('Your order') }}</span>
                            <span class="block text-sm text-muted">{{ trans_choice(':count item|:count items', $cart->itemCount(), ['count' => $cart->itemCount()]) }}</span>
                        </span>
                        <span class="flex items-center gap-2 text-base font-bold">
                            {{ Money::format($cart->totalCents()) }}
                            <svg class="size-5 text-muted transition" x-bind:class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                        </span>
                    </button>
                    <div class="hidden lg:block">
                        <h2 class="text-lg font-bold">{{ __('Your order') }}</h2>
                    </div>
                    <div x-show="open || wide" class="max-lg:max-h-[50vh] max-lg:overflow-y-auto">
                    <p class="mt-1 text-sm text-muted">{{ __('For :organization', ['organization' => $campaign->organization->name]) }}</p>

                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($lines as $line)
                            <li wire:key="line-{{ $line->key }}" class="py-3">
                                <div class="flex justify-between gap-3 text-sm">
                                    <span>
                                        <span class="font-medium">{{ $line->campaignDesign->design->localized('name') }}</span>
                                        <span class="block text-xs text-muted">{{ collect([$line->size->localized('name'), $line->flavour?->localized('name')])->filter()->implode(' · ') }}</span>
                                    </span>
                                    <span class="font-medium">{{ Money::format($line->totalCents()) }}</span>
                                </div>
                                @if ($step < 3)
                                    <div class="mt-2 flex items-center gap-3 text-sm">
                                        <div class="flex items-center rounded-lg ring-1 ring-line">
                                            <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity - 1 }})" class="flex size-10 items-center justify-center text-muted hover:text-ink sm:size-8" aria-label="{{ __('Fewer') }}">−</button>
                                            <span class="w-6 text-center">{{ $line->quantity }}</span>
                                            <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity + 1 }})" class="flex size-10 items-center justify-center text-muted hover:text-ink sm:size-8" aria-label="{{ __('More') }}">+</button>
                                        </div>
                                        <button type="button" wire:click="remove('{{ $line->key }}')" class="min-h-10 text-xs text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Remove') }}</button>
                                    </div>
                                @else
                                    <p class="mt-1 text-xs text-muted">{{ __('Qty') }} {{ $line->quantity }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-2 space-y-1 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between text-muted"><dt>{{ __('Subtotal') }}</dt><dd>{{ Money::format($cart->subtotalCents()) }}</dd></div>
                        <div class="flex justify-between text-muted"><dt>{{ __('Taxes') }}</dt><dd>{{ Money::format($cart->taxCents()) }}</dd></div>
                        <div class="flex justify-between pt-1 text-base font-bold"><dt>{{ __('Total') }}</dt><dd>{{ Money::format($cart->totalCents()) }}</dd></div>
                    </dl>

                    </div>

                    @if ($step < 3)
                    <div class="mt-4 hidden lg:block" wire:key="turnstile-desktop" wire:ignore
                         x-data="{ id: null, render() { if (this.id !== null || ! this.$el.offsetParent || ! window.turnstile) { return; } this.id = turnstile.render(this.$refs.widget, { sitekey: @js(config('services.turnstile.site_key')), language: @js(app()->getLocale()), callback: (token) => this.$wire.turnstileToken = token, 'expired-callback': () => this.$wire.turnstileToken = '' }); } }"
                         x-init="render(); window.addEventListener('turnstile-ready', () => render(), { once: true })"
                         x-on:resize.window.debounce.200ms="render()"
                         x-on:turnstile-reset.window="id !== null && turnstile.reset(id)">
                        <div x-ref="widget"></div>
                    </div>
                    @error('turnstileToken') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    @endif
                    <div class="hidden lg:block">
                    <p class="mt-4 flex items-center justify-center gap-1.5 text-sm font-medium text-ink"><svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg> {{ __('Secure payment by Stripe') }}</p>
                    <p class="mt-3 rounded-xl bg-surface px-3 py-2 text-center text-xs text-ink">
                        <strong>{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        @if ($policy)<a href="{{ $policy->url() }}" class="underline underline-offset-2 hover:text-orange-deep" target="_blank">{{ $policy->localized('title') }}</a>@endif
                    </p>
                    </div>
                </div>
            </aside>
        </div>
    @endif
</div>

@push('head')
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        // Stripe's Payment Element for the order's PaymentIntent, in the storefront's look.
        window.stripePayment = (config) => ({
            ready: false,
            busy: false,
            error: null,
            stripe: null,
            elements: null,
            init() {
                this.stripe = Stripe(config.publishableKey, { locale: config.locale });
                this.elements = this.stripe.elements({
                    clientSecret: config.clientSecret,
                    locale: config.locale,
                    fonts: [{ cssSrc: 'https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600' }],
                    appearance: {
                        theme: 'stripe',
                        variables: {
                            colorPrimary: '#1E1E2C',
                            colorText: '#1E1E2C',
                            colorDanger: '#dc2626',
                            fontFamily: '"Plus Jakarta Sans", system-ui, sans-serif',
                            borderRadius: '12px',
                            spacingUnit: '4px',
                        },
                        rules: { '.Input:focus': { borderColor: '#F29F67', boxShadow: '0 0 0 2px #F29F67' } },
                    },
                });
                // The buyer already gave these in step 2: Stripe (and Link) shouldn't ask again.
                const element = this.elements.create('payment', { layout: 'tabs', defaultValues: { billingDetails: config.billingDetails } });
                element.on('ready', () => { this.ready = true; });
                element.mount(this.$refs.element);
            },
            async pay() {
                this.busy = true;
                this.error = null;
                const { error, paymentIntent } = await this.stripe.confirmPayment({
                    elements: this.elements,
                    confirmParams: { return_url: config.returnUrl },
                    redirect: 'if_required',
                });
                if (error) {
                    this.error = error.type === 'card_error' || error.type === 'validation_error' ? error.message : config.failed;
                    this.busy = false;
                    return;
                }
                window.location.href = config.returnUrl + '&payment_intent=' + encodeURIComponent(paymentIntent.id);
            },
        });
    </script>
    <script>window.onTurnstileLoad = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad" async defer></script>
@endpush
