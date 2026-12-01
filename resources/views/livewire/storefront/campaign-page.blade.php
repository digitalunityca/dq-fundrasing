@php
    use App\Enums\CampaignStatus;
    use App\Support\Money;
    $organization = $campaign->organization;
    $store = $campaign->store;
    $logo = $campaign->logoUrl();
    $lines = $cart->lines();
    $dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j');
@endphp
<div>
    {{-- Campaign intro --}}
    <section class="flex flex-col gap-4 rounded-3xl bg-white p-5 sm:flex-row sm:items-center sm:gap-6 sm:p-8">
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ $organization->name }}" class="size-16 shrink-0 rounded-2xl object-contain sm:size-28">
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-orange-deep">{{ $campaign->name }}</p>
            <h1 class="mt-1 text-2xl font-bold text-ink sm:text-3xl">{{ $organization->name }}</h1>
            @if ($campaign->localized('message'))
                <p class="mt-3 max-w-2xl whitespace-pre-line text-muted">{{ $campaign->localized('message') }}</p>
            @endif
            <dl class="mt-5 flex flex-col gap-2 text-sm sm:flex-row sm:flex-wrap">
                <div class="rounded-2xl bg-surface px-3 py-2 sm:rounded-full sm:py-1.5">
                    <dt class="sr-only">{{ __('Orders') }}</dt>
                    <dd>{{ __('Orders from :start to :end', ['start' => $dayMonth($campaign->sale_starts_on), 'end' => $dayMonth($campaign->sale_ends_on)]) }}</dd>
                </div>
                <div class="rounded-2xl bg-surface px-3 py-2 sm:rounded-full sm:py-1.5">
                    <dt class="sr-only">{{ __('Pickup') }}</dt>
                    <dd>{{ __('Pickup from :start to :end at :store', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if ($status !== CampaignStatus::Open)
        {{-- Outside the sale period: an info page, never an error --}}
        <section class="mt-6 rounded-3xl bg-white p-8 text-center">
            @if ($status === CampaignStatus::Draft)
                <h2 class="text-xl font-bold">{{ __('This campaign is not online yet') }}</h2>
                <p class="mt-2 text-muted">{{ __('Come back soon. Thank you for supporting the organization!') }}</p>
            @elseif ($status === CampaignStatus::Scheduled)
                <h2 class="text-xl font-bold">{{ __('Sales open on :date', ['date' => $dayMonth($campaign->sale_starts_on)]) }}</h2>
                <p class="mt-2 text-muted">{{ __('Come back then to order your cakes. Thank you for supporting the organization!') }}</p>
            @else
                <h2 class="text-xl font-bold">{{ __('Campaign ended') }}</h2>
                <p class="mt-2 text-muted">{{ __('Orders are no longer taken for this campaign.') }}</p>
                <p class="mt-2 text-muted">{{ __('Pickup from :start to :end at :store.', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</p>
                <p class="mt-1 text-muted">{{ __('Thank you for supporting the organization!') }}</p>
            @endif
        </section>

        {{-- Point the visitor to the campaigns selling today --}}
        @if ($sellingCampaigns->isNotEmpty())
            <section class="mt-10" aria-labelledby="other-campaigns-heading">
                <h2 id="other-campaigns-heading" class="text-xl font-bold">{{ __('Campaigns on now') }}</h2>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sellingCampaigns as $sellingCampaign)
                        @include('storefront.partials.campaign-card', ['campaign' => $sellingCampaign, 'headingTag' => 'h3'])
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        {{-- Jump to a category --}}
        @if ($sections->count() > 1)
            <nav class="-mx-4 mt-6 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0" aria-label="{{ __('Categories') }}">
                @foreach ($sections as $section)
                    <a href="#categorie-{{ $section['category']->id }}" wire:key="nav-{{ $section['category']->id }}"
                       class="flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-full bg-white px-4 text-sm font-semibold text-ink ring-1 ring-line transition hover:bg-navy hover:text-white hover:ring-navy">
                        {{ $section['category']->localized('name') }}
                    </a>
                @endforeach
            </nav>
        @endif

        {{-- One campaign per cart: products of another campaign must be ordered or removed first --}}
        @if ($otherCampaign)
            <section class="mt-6 rounded-3xl bg-amber-50 p-5 text-amber-900 ring-1 ring-amber-200 sm:p-6" role="alert">
                <h2 class="font-bold">{{ __('Your cart holds products for another campaign') }}</h2>
                <p class="mt-1 text-sm">{{ __('An order supports one campaign. Finish your order for :campaign, or empty that cart to shop here.', ['campaign' => $otherCampaign->organization->name.' · '.$otherCampaign->name]) }}</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ \App\Support\Storefront::route('checkout', ['campaignSlug' => $otherCampaign->slug]) }}" class="rounded-xl bg-navy px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy/90">{{ __('Finish that order') }}</a>
                    <button type="button" wire:click="emptyOtherCart" wire:confirm="{{ __('Empty the cart for :campaign?', ['campaign' => $otherCampaign->name]) }}" class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-amber-900 ring-1 ring-amber-300 hover:bg-amber-100">{{ __('Empty that cart') }}</button>
                </div>
            </section>
        @endif

        {{-- 1. Who the buyer supports (only when the campaign has participants) --}}
        @if ($participants->isNotEmpty())
            <section class="mt-6 rounded-3xl bg-white p-5 sm:p-6" aria-labelledby="participant-heading"
                     x-data="{ search: '', choice: @js($participantChoice), open: @js($participantChoice === null),
                               choices: @js($participants->map(fn ($name, $value) => ['value' => (string) $value, 'name' => $name])->values()),
                               get matches() { const q = this.search.trim().toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, ''); return q === '' ? this.choices : this.choices.filter((c, i) => i === 0 || c.name.toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '').includes(q)); },
                               label(value) { return (this.choices.find(c => c.value === value) || {}).name },
                               pick(value) { this.choice = value; this.open = false; this.search = ''; $wire.chooseParticipant(value); } }">
                <h2 id="participant-heading" class="text-lg font-bold"><span class="text-orange-deep">1.</span> {{ __('Who are you supporting?') }}</h2>
                <template x-if="! open && choice">
                    <p class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                        <span class="rounded-full bg-emerald-50 px-3 py-1 font-semibold text-emerald-700">✓ <span x-text="label(choice)"></span></span>
                        <button type="button" x-on:click="open = true; $nextTick(() => $refs.search.focus())" class="font-medium text-orange-deep underline-offset-2 hover:underline">{{ __('Change') }}</button>
                    </p>
                </template>
                <div x-show="open" x-cloak>
                    <p class="mt-1 text-sm text-muted">{{ __('Type the first name of the person, or choose the organization in general.') }}</p>
                    <input type="search" x-ref="search" x-model="search" autocomplete="off" placeholder="{{ __('Search a name') }}" aria-label="{{ __('Search a name') }}"
                           class="mt-3 w-full rounded-xl border-0 px-4 py-3 ring-1 ring-line focus:ring-2 focus:ring-orange sm:max-w-sm">
                    <ul class="mt-3 grid max-h-72 gap-1.5 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3" role="listbox" aria-labelledby="participant-heading">
                        <template x-for="item in matches" :key="item.value">
                            <li>
                                <button type="button" role="option" x-on:click="pick(item.value)" x-bind:aria-selected="choice === item.value"
                                        x-bind:class="choice === item.value ? 'bg-navy text-white ring-navy' : (item.value === @js(\App\Support\Cart::GENERAL) ? 'bg-surface ring-line font-semibold' : 'ring-line hover:bg-surface')"
                                        class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm ring-1 transition" x-text="item.name"></button>
                            </li>
                        </template>
                    </ul>
                    <p x-show="matches.length === 1 && search.trim() !== ''" class="mt-2 text-sm text-muted">{{ __('No participant with this name. You can choose the organization in general.') }}</p>
                </div>
            </section>
        @endif

        <div class="mt-10 space-y-14">
            @foreach ($sections as $section)
                <section id="categorie-{{ $section['category']->id }}" wire:key="category-{{ $section['category']->id }}" class="scroll-mt-24">
                    <div class="border-l-4 border-orange pl-4">
                        <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $section['category']->localized('name') }}</h2>
                        @if ($section['category']->localized('description'))
                            <p class="mt-1 text-muted">{{ $section['category']->localized('description') }}</p>
                        @endif
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($section['offers'] as $offer)
                            @php
                                $design = $offer->design;
                                $image = $design->getFirstMediaUrl('image', 'card');
                                $sizes = $offer->sizes->sortBy('position')->values();
                                $prices = $sizes->mapWithKeys(fn ($size) => [$size->id => $size->price_cents]);
                                $inCart = $lines->where('campaignDesign.id', $offer->id)->sum('quantity');
                            @endphp
                            <article wire:key="offer-{{ $offer->id }}"
                                     x-data="{
                                        size: {{ $sizes->count() === 1 ? $sizes->first()->id : 'null' }}, flavour: '', qty: 1, added: false, needsFlavour: false, needsSize: false, requiresFlavour: {{ $offer->flavours->isNotEmpty() ? 'true' : 'false' }},
                                        prices: @js($prices),
                                        money(cents) { return new Intl.NumberFormat(@js(app()->getLocale() === 'fr' ? 'fr-CA' : 'en-CA'), { style: 'currency', currency: 'CAD' }).format(cents / 100) },
                                     }"
                                     class="flex flex-col overflow-hidden rounded-2xl bg-white">
                                <div class="relative aspect-[4/3] bg-surface sm:aspect-square">
                                    @if ($image)
                                        <img src="{{ $image }}" alt="" loading="lazy" class="size-full bg-white object-contain p-3">
                                    @else
                                        {{-- No picture yet: a neutral placeholder, not another design's photo --}}
                                        <div class="flex size-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-surface to-orange/15 p-6 text-center">
                                            <svg class="size-12 text-orange-deep/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3"/><path d="M12 8v3"/><path d="M17 8v3"/><path d="M7 4h.01"/><path d="M12 4h.01"/><path d="M17 4h.01"/></svg>
                                            <span class="text-sm font-semibold text-navy/70">{{ $design->localized('name') }}</span>
                                        </div>
                                    @endif
                                    @if ($inCart > 0)
                                        <span class="absolute left-3 top-3 rounded-full bg-navy px-2.5 py-1 text-xs font-semibold text-white">{{ trans_choice(':count in cart|:count in cart', $inCart, ['count' => $inCart]) }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="font-semibold leading-snug">{{ $design->localized('name') }}</h3>
                                        @php($priceRange = $prices->min() === $prices->max() ? \App\Support\Money::format($prices->min()) : \App\Support\Money::format($prices->min()).' – '.\App\Support\Money::format($prices->max()))
                                        <span class="shrink-0 whitespace-nowrap text-sm font-semibold text-orange-deep" x-text="size ? money(prices[size]) : @js($priceRange)">{{ $priceRange }}</span>
                                    </div>
                                    @if ($design->localized('description'))
                                        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $design->localized('description') }}</p>
                                    @endif

                                    <fieldset class="mt-3">
                                        <legend class="mb-1.5 text-xs font-semibold" x-bind:class="needsSize ? 'text-red-600' : 'text-muted'">{{ __('Choose a size') }}</legend>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($sizes as $size)
                                                <label wire:key="size-{{ $offer->id }}-{{ $size->id }}" class="cursor-pointer" title="{{ $size->localized('servings') }}">
                                                    <input type="radio" class="peer sr-only" name="size-{{ $offer->id }}" value="{{ $size->id }}" x-model.number="size" x-on:change="needsSize = false">
                                                    <span class="flex min-h-11 flex-col justify-center rounded-lg px-3 py-1 text-sm leading-tight ring-1 ring-line transition sm:min-h-9 sm:px-2.5 sm:text-xs peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange">
                                                        <span>{{ $size->localized('name') }}</span>
                                                        <span class="font-semibold">{{ \App\Support\Money::format($size->price_cents) }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @if ($sizes->contains(fn ($size) => filled($size->localized('servings'))))
                                            <p class="mt-1.5 text-xs text-muted">
                                                @foreach ($sizes as $size)
                                                    <span x-show="size === {{ $size->id }}" x-cloak>{{ $size->localized('servings') }}</span>
                                                @endforeach
                                            </p>
                                        @endif
                                        <p x-show="needsSize" x-cloak class="mt-1.5 text-xs text-red-600">{{ __('Pick a size first.') }}</p>
                                    </fieldset>

                                    @if ($offer->flavours->isNotEmpty())
                                        <fieldset class="mt-3">
                                            <legend class="mb-1.5 text-xs font-semibold" x-bind:class="needsFlavour ? 'text-red-600' : 'text-muted'">{{ __('Choose a flavour') }}</legend>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($offer->flavours as $flavour)
                                                    <label wire:key="flavour-{{ $offer->id }}-{{ $flavour->id }}" class="cursor-pointer">
                                                        <input type="radio" class="peer sr-only" name="flavour-{{ $offer->id }}" value="{{ $flavour->id }}" x-model="flavour" x-on:change="needsFlavour = false">
                                                        <span class="flex min-h-10 items-center rounded-lg px-3 text-sm ring-1 ring-line transition peer-checked:bg-navy peer-checked:text-white peer-checked:ring-navy peer-focus-visible:ring-2 peer-focus-visible:ring-orange sm:min-h-8 sm:px-2.5 sm:text-xs">{{ $flavour->localized('name') }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <p x-show="needsFlavour" x-cloak class="mt-1.5 text-xs text-red-600">{{ __('Pick a flavour first.') }}</p>
                                        </fieldset>
                                    @endif

                                    <div class="mt-auto flex items-center gap-2 pt-4">
                                        <div class="flex items-center rounded-lg ring-1 ring-line">
                                            <button type="button" class="flex size-11 items-center justify-center text-lg leading-none text-muted hover:text-ink sm:size-9" x-on:click="qty = Math.max(1, qty - 1)" aria-label="{{ __('Fewer') }}">−</button>
                                            <input type="number" min="1" x-model.number="qty" class="w-8 border-0 bg-transparent p-0 text-center text-base sm:text-sm [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none" aria-label="{{ __('Quantity') }}">
                                            <button type="button" class="flex size-11 items-center justify-center text-lg leading-none text-muted hover:text-ink sm:size-9" x-on:click="qty++" aria-label="{{ __('More') }}">+</button>
                                        </div>
                                        <button type="button"
                                                @disabled($otherCampaign)
                                                x-on:click="needsSize = ! size; needsFlavour = requiresFlavour && ! flavour; if (needsSize || needsFlavour) { return; } $wire.add({{ $offer->id }}, size, flavour ? Number(flavour) : null, qty).then(() => { added = true; qty = 1; setTimeout(() => added = false, 1500) })"
                                                class="min-h-11 flex-1 whitespace-nowrap rounded-lg bg-orange px-2 text-sm font-semibold sm:min-h-9 sm:text-[13px] text-navy transition hover:bg-orange-light disabled:cursor-not-allowed disabled:opacity-40">
                                            <span x-show="! added">{{ __('Add') }}<span x-show="size" x-text="' · ' + money(prices[size] * Math.max(1, qty || 1))"></span></span>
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

        @if ($lines->isNotEmpty())
            <div class="mt-12 flex justify-center">
                <a href="{{ \App\Support\Storefront::route('checkout') }}" class="rounded-xl bg-navy px-8 py-3 text-sm font-semibold text-white transition hover:bg-navy/90">
                    {{ __('Checkout') }} · {{ \App\Support\Money::format($cart->totalCents()) }}
                </a>
            </div>
        @endif
    @endif
</div>
