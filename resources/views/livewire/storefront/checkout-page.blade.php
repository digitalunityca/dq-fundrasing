@php
    use App\Support\Money;
    $input = 'mt-1 w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-sm ring-1 ring-line placeholder:text-muted/60 focus:ring-2 focus:ring-orange';
    $label = 'block text-sm font-medium';
    $error = 'mt-1 text-xs text-red-600';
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
        <form wire:submit="placeOrder" class="mt-6 grid gap-8 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- Pickup --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Pickup') }}</h2>
                    <p class="mt-1 text-sm text-muted">
                        {{ __('At :store, :address, during opening hours.', ['store' => $campaign->store->name, 'address' => $campaign->store->full_address]) }}
                    </p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-3">
                        @foreach ($dates as $value => $dateLabel)
                            <label wire:key="date-{{ $value }}" class="cursor-pointer">
                                <input type="radio" wire:model="pickupDate" value="{{ $value }}" class="peer sr-only">
                                <span class="block rounded-xl px-3 py-2.5 text-center text-sm ring-1 ring-line transition peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange">{{ $dateLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('pickupDate') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </section>

                {{-- Buyer --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Your details') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('We send the confirmation by email. Your details are only used for this order.') }}</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="{{ $label }}">{{ __('First name') }}
                            <input type="text" wire:model="firstName" autocomplete="given-name" class="{{ $input }}">
                            @error('firstName') <span class="{{ $error }} block">{{ $message }}</span> @enderror
                        </label>
                        <label class="{{ $label }}">{{ __('Last name') }}
                            <input type="text" wire:model="lastName" autocomplete="family-name" class="{{ $input }}">
                            @error('lastName') <span class="{{ $error }} block">{{ $message }}</span> @enderror
                        </label>
                        <label class="{{ $label }}">{{ __('Email') }}
                            <input type="email" wire:model="email" autocomplete="email" class="{{ $input }}">
                            @error('email') <span class="{{ $error }} block">{{ $message }}</span> @enderror
                        </label>
                        <label class="{{ $label }}">{{ __('Phone') }}
                            <input type="tel" wire:model="phone" autocomplete="tel" placeholder="514-555-0123" class="{{ $input }}">
                            @error('phone') <span class="{{ $error }} block">{{ $message }}</span> @enderror
                        </label>
                    </div>
                </section>

                {{-- Student --}}
                <section class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Student code (optional)') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('The 6-character code on the student\'s card, so the sale is credited to them.') }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <input type="text" wire:model.live.debounce.400ms="studentCode" maxlength="20" autocomplete="off" placeholder="K7M2QP" class="{{ $input }} mt-0 w-40 font-mono uppercase tracking-widest">
                        @if ($supportedCode)
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm text-emerald-700">✓ {{ __('You are supporting student :code', ['code' => $supportedCode]) }}</span>
                        @endif
                    </div>
                    @error('studentCode') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </section>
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
                                <div class="mt-2 flex items-center gap-3 text-sm">
                                    <div class="flex items-center rounded-lg ring-1 ring-line">
                                        <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity - 1 }})" class="px-2.5 py-1 text-muted hover:text-ink" aria-label="{{ __('Fewer') }}">−</button>
                                        <span class="w-6 text-center">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="updateQuantity('{{ $line->key }}', {{ $line->quantity + 1 }})" class="px-2.5 py-1 text-muted hover:text-ink" aria-label="{{ __('More') }}">+</button>
                                    </div>
                                    <button type="button" wire:click="remove('{{ $line->key }}')" class="text-xs text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Remove') }}</button>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-2 space-y-1 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between text-muted"><dt>{{ __('Subtotal') }}</dt><dd>{{ Money::format($cart->subtotalCents()) }}</dd></div>
                        <div class="flex justify-between text-muted"><dt>{{ __('Taxes') }}</dt><dd>{{ Money::format($cart->taxCents()) }}</dd></div>
                        <div class="flex justify-between pt-1 text-base font-bold"><dt>{{ __('Total') }}</dt><dd>{{ Money::format($cart->totalCents()) }}</dd></div>
                    </dl>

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
                        <span wire:loading.remove wire:target="placeOrder">{{ __('Pay :amount', ['amount' => Money::format($cart->totalCents())]) }}</span>
                        <span wire:loading wire:target="placeOrder">{{ __('One moment…') }}</span>
                    </button>
                    <p class="mt-3 text-center text-xs text-muted">{{ __('Secure payment by Stripe: card, Apple Pay or Google Pay.') }}</p>
                    <p class="mt-3 rounded-xl bg-surface px-3 py-2 text-center text-xs text-ink">
                        <strong>{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
                        <a href="{{ route('storefront.policy') }}" class="underline underline-offset-2 hover:text-orange-deep" target="_blank">{{ __('Sales policy') }}</a>
                    </p>
                </div>
            </aside>
        </form>
    @endif
</div>

@push('head')
    <script>window.onTurnstileLoad = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad" async defer></script>
@endpush
