@php
    use App\Support\Money;
    $input = 'mt-1 w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-sm ring-1 ring-line placeholder:text-muted/60 focus:ring-2 focus:ring-orange aria-invalid:ring-2 aria-invalid:ring-red-500';
    $label = 'block text-sm font-medium';
    $error = 'mt-1 block text-xs text-red-600';
    $required = '<span class="text-orange-deep" aria-hidden="true">*</span>';
@endphp
<div>
    <a href="{{ route('storefront.home') }}" class="text-sm text-muted hover:text-ink">← {{ __('Keep shopping') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('Checkout') }}</h1>

    @if ($lines->isEmpty())
        <div class="mt-6 rounded-3xl bg-white p-8 text-center">
            <p class="text-muted">{{ __('Your cart is empty. Pick a cake to get started.') }}</p>
            <a href="{{ route('storefront.home') }}" class="mt-4 inline-block rounded-xl bg-orange px-5 py-2.5 text-sm font-semibold text-navy hover:bg-orange-light">{{ __('See the cakes') }}</a>
        </div>
    @else
        <form wire:submit="placeOrder" novalidate class="mt-6 grid gap-8 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @if ($order)
                    {{-- Step 2: pay on the page, in Stripe's Payment Element --}}
                    <section class="rounded-3xl bg-white p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h2 class="text-lg font-bold">{{ __('Your details') }}</h2>
                                <p class="mt-2 text-sm">{{ $dates[$order->pickup_date->toDateString()] ?? $order->pickup_date->toDateString() }} · {{ $campaign->store->name }}</p>
                                <p class="mt-1 text-sm text-muted">{{ $order->buyerName() }} · {{ $order->buyer_email }} · {{ $order->buyer_phone }}</p>
                                @if ($order->student_id)
                                    <p class="mt-1 text-sm text-emerald-700">✓ {{ __('You are supporting student :code', ['code' => $studentCode]) }}</p>
                                @endif
                            </div>
                            <button type="button" wire:click="editDetails" class="shrink-0 text-sm font-medium text-orange-deep underline-offset-2 hover:underline">{{ __('Edit') }}</button>
                        </div>
                    </section>

                    <section wire:key="payment-{{ $order->id }}" wire:ignore
                             x-data="stripePayment(@js([
                                 'publishableKey' => $publishableKey,
                                 'clientSecret' => $clientSecret,
                                 'returnUrl' => $order->confirmationUrl(),
                                 'locale' => app()->getLocale(),
                                 'failed' => __('The payment did not go through. Check your details or try another card.'),
                             ]))"
                             class="rounded-3xl bg-white p-6">
                        <h2 class="text-lg font-bold">{{ __('Payment') }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ __('Secure payment by Stripe: card, Apple Pay or Google Pay.') }}</p>
                        <div x-show="! ready" class="mt-5 flex items-center gap-3 text-sm text-muted">
                            <span class="size-4 animate-spin rounded-full border-2 border-orange border-t-transparent"></span> {{ __('Loading the payment form…') }}
                        </div>
                        <div x-ref="element" class="mt-5"></div>
                        <p x-show="error" x-text="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700"></p>
                        <button type="button" x-on:click="pay()" x-bind:disabled="busy || ! ready"
                                class="mt-5 w-full rounded-xl bg-orange px-4 py-3 text-sm font-semibold text-navy transition hover:bg-orange-light disabled:cursor-not-allowed disabled:opacity-40">
                            <span x-show="! busy">{{ __('Pay :amount', ['amount' => Money::format($order->total_cents)]) }}</span>
                            <span x-show="busy" x-cloak>{{ __('One moment…') }}</span>
                        </button>
                        <p class="mt-3 rounded-xl bg-surface px-3 py-2 text-center text-xs text-ink">
                            <strong>{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        </p>
                    </section>
                @else
                {{-- Pickup --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 id="pickup-heading" class="text-lg font-bold">{{ __('Pickup day') }} {!! $required !!}</h2>
                    <p class="mt-1 text-sm text-muted">
                        {{ __('At :store, :address, during opening hours.', ['store' => $campaign->store->name, 'address' => $campaign->store->full_address]) }}
                    </p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-3" role="radiogroup" aria-labelledby="pickup-heading" aria-required="true">
                        @foreach ($dates as $value => $dateLabel)
                            <label wire:key="date-{{ $value }}" class="cursor-pointer">
                                <input type="radio" wire:model.live="pickupDate" value="{{ $value }}" class="peer sr-only">
                                <span class="block rounded-xl px-3 py-2.5 text-center text-sm ring-1 ring-line transition peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange">{{ $dateLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('pickupDate') <p class="{{ $error }} mt-2">{{ $message }}</p> @enderror
                </section>

                {{-- Buyer --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Your details') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('We send the confirmation by email. Your details are only used for this order.') }}</p>
                    <p class="mt-1 text-xs text-muted">{!! $required !!} {{ __('Required') }}</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="firstName" class="{{ $label }}">{{ __('First name') }} {!! $required !!}</label>
                            <input id="firstName" type="text" wire:model.live.blur="firstName" autocomplete="given-name" required aria-required="true"
                                   @error('firstName') aria-invalid="true" aria-describedby="firstName-error" @enderror class="{{ $input }}">
                            @error('firstName') <span id="firstName-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="lastName" class="{{ $label }}">{{ __('Last name') }} {!! $required !!}</label>
                            <input id="lastName" type="text" wire:model.live.blur="lastName" autocomplete="family-name" required aria-required="true"
                                   @error('lastName') aria-invalid="true" aria-describedby="lastName-error" @enderror class="{{ $input }}">
                            @error('lastName') <span id="lastName-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">{{ __('Email') }} {!! $required !!}</label>
                            <input id="email" type="email" wire:model.live.blur="email" autocomplete="email" placeholder="{{ __('name@example.com') }}" required aria-required="true"
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="{{ $input }}">
                            @error('email') <span id="email-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="phone" class="{{ $label }}">{{ __('Phone') }} {!! $required !!}</label>
                            <input id="phone" type="tel" inputmode="tel" x-mask="(999) 999-9999" wire:model.live.blur="phone" autocomplete="tel" placeholder="(514) 555-0123" required aria-required="true"
                                   @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror class="{{ $input }}">
                            @unless ($errors->has('phone')) <span class="mt-1 block text-xs text-muted">{{ __('10 digits, e.g. (514) 555-0123') }}</span> @endunless
                            @error('phone') <span id="phone-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </section>

                {{-- Student --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Student code (optional)') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('The 6-character code on the student\'s card, so the sale is credited to them.') }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <input type="text" wire:model.live.debounce.400ms="studentCode" aria-label="{{ __('Student code (optional)') }}" @error('studentCode') aria-invalid="true" @enderror maxlength="20" autocomplete="off" placeholder="K7M2QP" class="{{ $input }} mt-0 w-40 font-mono uppercase tracking-widest">
                        @if ($supportedCode)
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm text-emerald-700">✓ {{ __('You are supporting student :code', ['code' => $supportedCode]) }}</span>
                        @endif
                    </div>
                    @error('studentCode') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </section>
                @endif
            </div>

            {{-- Summary --}}
            <aside class="lg:sticky lg:top-6 lg:self-start">
                <div class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Your order') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('For :school', ['school' => $campaign->school->name]) }}</p>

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
                                @unless ($order)
                                <div class="mt-2 flex items-center gap-3 text-sm">
                                    <div class="flex items-center rounded-lg ring-1 ring-line">
                                        <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity - 1 }})" class="px-2.5 py-1 text-muted hover:text-ink" aria-label="{{ __('Fewer') }}">−</button>
                                        <span class="w-6 text-center">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity + 1 }})" class="px-2.5 py-1 text-muted hover:text-ink" aria-label="{{ __('More') }}">+</button>
                                    </div>
                                    <button type="button" wire:click="remove('{{ $line->key }}')" class="text-xs text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Remove') }}</button>
                                </div>
                                @else
                                <p class="mt-1 text-xs text-muted">{{ __('Qty') }} {{ $line->quantity }}</p>
                                @endunless
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-2 space-y-1 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between text-muted"><dt>{{ __('Subtotal') }}</dt><dd>{{ Money::format($cart->subtotalCents()) }}</dd></div>
                        <div class="flex justify-between text-muted"><dt>{{ __('Taxes') }}</dt><dd>{{ Money::format($cart->taxCents()) }}</dd></div>
                        <div class="flex justify-between pt-1 text-base font-bold"><dt>{{ __('Total') }}</dt><dd>{{ Money::format($cart->totalCents()) }}</dd></div>
                    </dl>

                    @unless ($order)
                    <div class="mt-5" wire:ignore
                         x-data="{ id: null }"
                         x-init="
                            const render = () => { id = turnstile.render($refs.widget, { sitekey: @js(config('services.turnstile.site_key')), language: @js(app()->getLocale()), callback: (token) => $wire.turnstileToken = token }) };
                            window.turnstile ? render() : window.addEventListener('turnstile-ready', render, { once: true });
                         "
                         x-on:turnstile-reset.window="id !== null && turnstile.reset(id)">
                        <div x-ref="widget"></div>
                    </div>
                    @error('turnstileToken') <p class="{{ $error }}">{{ $message }}</p> @enderror

                    <button type="submit"
                            class="mt-4 w-full rounded-xl bg-orange px-4 py-3 text-sm font-semibold text-navy transition hover:bg-orange-light disabled:cursor-not-allowed disabled:opacity-40">
                        <span wire:loading.remove wire:target="placeOrder">{{ __('Continue to payment') }}</span>
                        <span wire:loading wire:target="placeOrder">{{ __('One moment…') }}</span>
                    </button>
                    @endunless
                    <p class="mt-3 text-center text-xs text-muted">{{ __('Secure payment by Stripe: card, Apple Pay or Google Pay.') }}</p>
                    <p class="mt-3 rounded-xl bg-surface px-3 py-2 text-center text-xs text-ink">
                        <strong>{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        @if ($policy = \App\Models\Page::policy())<a href="{{ $policy->url() }}" class="underline underline-offset-2 hover:text-orange-deep" target="_blank">{{ $policy->localized('title') }}</a>@endif
                    </p>
                </div>
            </aside>
        </form>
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
                const element = this.elements.create('payment', { layout: 'tabs' });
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
