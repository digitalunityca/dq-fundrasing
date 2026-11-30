@php
    use App\Enums\CampaignStatus;
    use App\Support\Money;
    $school = $campaign->school;
    $store = $campaign->store;
    $logo = $school->getFirstMediaUrl('logo', 'thumb');
    $lines = $cart->lines();
    $dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j');
@endphp
<div>
    {{-- Campaign intro --}}
    <section class="flex flex-col gap-6 rounded-3xl bg-white p-6 sm:flex-row sm:items-center sm:p-8">
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ $school->name }}" class="size-24 shrink-0 rounded-2xl object-contain sm:size-28">
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-orange-deep">{{ $campaign->name }}</p>
            <h1 class="mt-1 text-2xl font-bold text-ink sm:text-3xl">{{ $school->name }}</h1>
            @if ($campaign->localized('message'))
                <p class="mt-3 max-w-2xl whitespace-pre-line text-muted">{{ $campaign->localized('message') }}</p>
            @endif
            <dl class="mt-5 flex flex-wrap gap-2 text-sm">
                <div class="rounded-full bg-surface px-3 py-1.5">
                    <dt class="sr-only">{{ __('Orders') }}</dt>
                    <dd>{{ __('Orders from :start to :end', ['start' => $dayMonth($campaign->sale_starts_on), 'end' => $dayMonth($campaign->sale_ends_on)]) }}</dd>
                </div>
                <div class="rounded-full bg-surface px-3 py-1.5">
                    <dt class="sr-only">{{ __('Pickup') }}</dt>
                    <dd>{{ __('Pickup from :start to :end at :store', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if ($status !== CampaignStatus::Open)
        {{-- Outside the sale period: an info page, never an error --}}
        <section class="mt-6 rounded-3xl bg-white p-8 text-center">
            @if ($status === CampaignStatus::Scheduled)
                <h2 class="text-xl font-bold">{{ __('Sales open on :date', ['date' => $dayMonth($campaign->sale_starts_on)]) }}</h2>
                <p class="mt-2 text-muted">{{ __('Come back then to order your cakes. Thank you for supporting the school!') }}</p>
            @else
                <h2 class="text-xl font-bold">{{ __('Sales are closed') }}</h2>
                <p class="mt-2 text-muted">{{ __('Pickup from :start to :end at :store.', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</p>
                <p class="mt-1 text-muted">{{ __('Thank you for supporting the school!') }}</p>
            @endif
        </section>
    @else
        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            {{-- Products --}}
            <div class="space-y-10 lg:col-span-2">
                @foreach ($sections as $section)
                    <section wire:key="category-{{ $section['category']->id }}">
                        <h2 class="text-lg font-bold">{{ $section['category']->localized('name') }}</h2>
                        @if ($section['category']->localized('description'))
                            <p class="mt-1 text-sm text-muted">{{ $section['category']->localized('description') }}</p>
                        @endif

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ($section['offers'] as $offer)
                                @php
                                    $design = $offer->design;
                                    $image = $design->getFirstMediaUrl('image', 'card') ?: $section['category']->getFirstMediaUrl('image', 'card');
                                    $sizes = $offer->sizes->sortBy('position')->values();
                                    $prices = $sizes->mapWithKeys(fn ($size) => [$size->id => Money::format($size->price_cents)]);
                                @endphp
                                <article wire:key="offer-{{ $offer->id }}"
                                         x-data="{ size: {{ $sizes->first()?->id ?? 'null' }}, flavour: '', qty: 1, prices: @js($prices), added: false }"
                                         class="flex flex-col overflow-hidden rounded-2xl bg-white">
                                    <div class="aspect-[4/3] bg-surface">
                                        @if ($image)
                                            <img src="{{ $image }}" alt="" loading="lazy" class="size-full object-cover">
                                        @else
                                            <div class="flex size-full items-center justify-center text-4xl font-bold text-navy/15">DQ</div>
                                        @endif
                                    </div>
                                    <div class="flex flex-1 flex-col p-5">
                                        <div class="flex items-start justify-between gap-3">
                                            <h3 class="font-semibold">{{ $design->localized('name') }}</h3>
                                            <span class="shrink-0 font-semibold text-orange-deep" x-text="prices[size]">{{ $prices->first() }}</span>
                                        </div>
                                        @if ($design->localized('description'))
                                            <p class="mt-1 text-sm text-muted">{{ $design->localized('description') }}</p>
                                        @endif

                                        <fieldset class="mt-4">
                                            <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Size') }}</legend>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach ($sizes as $size)
                                                    <label wire:key="size-{{ $offer->id }}-{{ $size->id }}" class="cursor-pointer">
                                                        <input type="radio" class="peer sr-only" name="size-{{ $offer->id }}" value="{{ $size->id }}" x-model.number="size">
                                                        <span class="block rounded-xl px-3 py-2 text-sm ring-1 ring-line transition peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange">
                                                            {{ $size->localized('name') }}
                                                            @if ($size->localized('servings'))
                                                                <span class="block text-xs opacity-70">{{ $size->localized('servings') }}</span>
                                                            @endif
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </fieldset>

                                        @if ($offer->flavours->isNotEmpty())
                                            <label class="mt-4 block">
                                                <span class="mb-2 block text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Flavour') }}</span>
                                                <select x-model="flavour" class="w-full rounded-xl border-0 bg-surface px-3 py-2 text-sm ring-1 ring-line focus:ring-2 focus:ring-orange">
                                                    <option value="">{{ __('Choose a flavour') }}</option>
                                                    @foreach ($offer->flavours as $flavour)
                                                        <option value="{{ $flavour->id }}">{{ $flavour->localized('name') }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                        @endif

                                        <div class="mt-auto flex items-center gap-3 pt-5">
                                            <div class="flex items-center rounded-xl ring-1 ring-line">
                                                <button type="button" class="px-3 py-2 text-lg leading-none text-muted hover:text-ink" x-on:click="qty = Math.max(1, qty - 1)" aria-label="{{ __('Fewer') }}">−</button>
                                                <input type="number" min="1" x-model.number="qty" class="w-10 border-0 bg-transparent p-0 text-center text-sm [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none" aria-label="{{ __('Quantity') }}">
                                                <button type="button" class="px-3 py-2 text-lg leading-none text-muted hover:text-ink" x-on:click="qty++" aria-label="{{ __('More') }}">+</button>
                                            </div>
                                            <button type="button"
                                                    x-bind:disabled="{{ $offer->flavours->isNotEmpty() ? '! flavour' : 'false' }}"
                                                    x-on:click="$wire.add({{ $offer->id }}, size, flavour ? Number(flavour) : null, qty).then(() => { added = true; qty = 1; setTimeout(() => added = false, 1500) })"
                                                    class="flex-1 rounded-xl bg-orange px-4 py-2.5 text-sm font-semibold text-navy transition hover:bg-orange-light disabled:cursor-not-allowed disabled:opacity-40">
                                                <span x-show="! added">{{ __('Add to cart') }}</span>
                                                <span x-show="added" x-cloak>{{ __('Added') }} ✓</span>
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            {{-- Cart --}}
            <aside class="lg:sticky lg:top-6 lg:self-start">
                <div class="rounded-3xl bg-white p-6">
                    <h2 class="text-lg font-bold">{{ __('Your cart') }}</h2>

                    @if ($lines->isEmpty())
                        <p class="mt-3 text-sm text-muted">{{ __('Your cart is empty. Pick a cake to get started.') }}</p>
                    @else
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

                        <a href="{{ route('storefront.checkout') }}" class="mt-5 block rounded-xl bg-navy px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-navy/90">{{ __('Checkout') }}</a>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Mobile shortcut to the cart --}}
        @if ($lines->isNotEmpty())
            <a href="{{ route('storefront.checkout') }}" class="fixed inset-x-4 bottom-4 z-10 flex items-center justify-between rounded-2xl bg-navy px-5 py-3.5 text-sm font-semibold text-white shadow-lg lg:hidden">
                <span>{{ __('Checkout') }} ({{ $cart->itemCount() }})</span>
                <span>{{ Money::format($cart->totalCents()) }}</span>
            </a>
        @endif
    @endif
</div>
