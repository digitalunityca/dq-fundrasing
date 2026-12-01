@php
    use App\Enums\CampaignStatus;
    use App\Support\Money;
    $organization = $campaign->organization;
    $store = $campaign->store;
    $logo = $campaign->logoUrl();
    $lines = $cart->lines();
    $dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j');
    $icon = [
        'calendar' => '<svg class="size-4 shrink-0 text-brick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        'store' => '<svg class="size-4 shrink-0 text-brick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        'check' => '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
        'search' => '<svg class="size-[18px] shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
        'warning' => '<svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>',
        'cake' => '<svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3M12 8v3M17 8v3M7 4h.01M12 4h.01M17 4h.01"/></svg>',
    ];
@endphp
<div @class(['pb-16 sm:pb-20', 'max-lg:pb-36' => $status === CampaignStatus::Open && $lines->isNotEmpty()])>
    {{-- Campaign hero: who you support and when, with photos of what they sell running to the right edge --}}
    <section class="bg-white" aria-labelledby="campaign-heading">
        <div @class(['grid', 'lg:min-h-[min(560px,calc(100svh-4.5rem))] lg:grid-cols-12' => $heroPhotos->isNotEmpty()])>
            @if ($heroPhotos->isNotEmpty())
                <div @class(['grid gap-1 lg:order-last lg:col-span-6 lg:gap-1.5 xl:col-span-5', 'grid-cols-2' => $heroPhotos->count() === 2])>
                    @foreach ($heroPhotos as $photo)
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" width="660" height="660"
                             @class(['size-full object-cover lg:aspect-auto', 'aspect-[4/3] sm:aspect-[16/9]' => $heroPhotos->count() === 1, 'aspect-square sm:aspect-[4/3]' => $heroPhotos->count() === 2])>
                    @endforeach
                </div>
            @endif
            <div @class([
                'flex flex-col justify-center px-4 py-8 sm:px-6 sm:py-12 lg:py-14',
                'lg:col-span-6 lg:pl-[max(2.5rem,calc((100vw-1440px)/2+2.5rem))] lg:pr-14 xl:col-span-7' => $heroPhotos->isNotEmpty(),
                'wrap' => $heroPhotos->isEmpty(),
            ])>
                @if ($logo)
                    <span class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-card border border-line bg-white p-1.5 sm:size-24 sm:p-2">
                        <img src="{{ $logo }}" alt="{{ $organization->name }}" class="max-h-full max-w-full object-contain">
                    </span>
                @endif
                <h1 id="campaign-heading" @class(['font-display text-[2.5rem] font-semibold leading-[1] tracking-[-0.01em] text-balance sm:text-[3.5rem] xl:text-[4rem]', 'mt-5 sm:mt-6' => $logo])>{{ $organization->name }}</h1>
                <p class="mt-2.5 text-base font-bold text-brick sm:text-lg">{{ $campaign->name }}</p>
                @if ($campaign->localized('message'))
                    <p class="mt-4 max-w-[60ch] whitespace-pre-line text-[17px] leading-relaxed text-ink-soft">{{ $campaign->localized('message') }}</p>
                @endif
                <dl class="mt-7 max-w-xl divide-y divide-line border-y border-line text-[15px]">
                    <div class="flex items-center gap-3 py-3">
                        {!! $icon['calendar'] !!}
                        <dt class="sr-only">{{ __('Orders') }}</dt>
                        <dd>{{ __('Orders from :start to :end', ['start' => $dayMonth($campaign->sale_starts_on), 'end' => $dayMonth($campaign->sale_ends_on)]) }}</dd>
                    </div>
                    <div class="flex items-center gap-3 py-3">
                        {!! $icon['store'] !!}
                        <dt class="sr-only">{{ __('Pickup') }}</dt>
                        <dd>{{ __('Pickup from :start to :end at :store', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    @if ($status !== CampaignStatus::Open)
        <div class="wrap">
        {{-- Outside the sale period: an info page, never an error --}}
        <section class="mt-10 rounded-panel bg-white px-6 py-10 text-center sm:px-10 sm:py-12">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-orange-tint text-brick">{!! str_replace('size-4 shrink-0 text-brick', 'size-6', $icon['calendar']) !!}</span>
            @if ($status === CampaignStatus::Scheduled)
                <h2 class="mt-4 font-display text-h2-sm font-semibold text-balance sm:text-h2">{{ __('Sales open on :date', ['date' => $dayMonth($campaign->sale_starts_on)]) }}</h2>
                <p class="mx-auto mt-3 max-w-md text-ink-soft">{{ __('Come back then to order your cakes. Thank you for supporting the organization!') }}</p>
            @else
                <h2 class="mt-4 font-display text-h2-sm font-semibold sm:text-h2">{{ __('Campaign ended') }}</h2>
                <p class="mx-auto mt-3 max-w-md text-ink-soft">{{ __('Orders are no longer taken for this campaign.') }}</p>
                <p class="mx-auto mt-2 max-w-md text-ink-soft">{{ __('Pickup from :start to :end at :store.', ['start' => $dayMonth($campaign->pickup_starts_on), 'end' => $dayMonth($campaign->pickup_ends_on), 'store' => $store->name]) }}</p>
                <p class="mx-auto mt-2 max-w-md font-semibold">{{ __('Thank you for supporting the organization!') }}</p>
            @endif
        </section>

        {{-- Point the visitor to the campaigns selling today --}}
        @if ($sellingCampaigns->isNotEmpty())
            <section class="mt-12" aria-labelledby="other-campaigns-heading">
                <h2 id="other-campaigns-heading" class="border-b border-line pb-3 font-display text-h2-sm font-semibold sm:text-h2">{{ __('Campaigns on now') }}</h2>
                <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    @foreach ($sellingCampaigns as $sellingCampaign)
                        @include('storefront.partials.campaign-card', ['campaign' => $sellingCampaign, 'headingTag' => 'h3'])
                    @endforeach
                </ul>
            </section>
        @endif
        </div>
    @else
        <div class="wrap">
        {{-- One campaign per cart: products of another campaign must be ordered or removed first --}}
        @if ($otherCampaign)
            <section class="mt-8 flex gap-3 rounded-card border border-warning-line bg-warning-bg p-4 text-[#3d2a00] sm:p-5" role="alert">
                <span class="text-warning">{!! $icon['warning'] !!}</span>
                <div>
                    <h2 class="font-bold">{{ __('Your cart holds products for another campaign') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed">{{ __('An order supports one campaign. Finish your order for :campaign, or empty that cart to shop here.', ['campaign' => $otherCampaign->organization->name.' · '.$otherCampaign->name]) }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ \App\Support\Storefront::route('checkout', ['campaignSlug' => $otherCampaign->slug]) }}" class="btn-secondary min-h-11 px-4 text-sm">{{ __('Finish that order') }}</a>
                        <button type="button" wire:click="emptyOtherCart" wire:confirm="{{ __('Empty the cart for :campaign?', ['campaign' => $otherCampaign->name]) }}" class="btn-quiet min-h-11 border-[#e1c27a] text-sm">{{ __('Empty that cart') }}</button>
                    </div>
                </div>
            </section>
        @endif

        {{-- Who the buyer supports (only when the campaign has participants) --}}
        @if ($participants->isNotEmpty())
            <section class="mt-8 rounded-card bg-white p-4 sm:p-6" aria-labelledby="participant-heading"
                     x-data="{ search: '', choice: @js($participantChoice), open: @js($participantChoice === null),
                               choices: @js($participants->map(fn ($name, $value) => ['value' => (string) $value, 'name' => $name])->values()),
                               normalize(text) { return text.toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '') },
                               get matches() { const q = this.normalize(this.search.trim()); return q === '' ? this.choices : this.choices.filter((c, i) => i === 0 || this.normalize(c.name).includes(q)); },
                               limit: window.matchMedia('(min-width: 640px)').matches ? 9 : 5,
                               get names() { return this.matches.slice(1) },
                               get visible() { return this.search.trim() === '' ? this.names.slice(0, this.limit) : this.names },
                               get hidden() { return this.names.length - this.visible.length },
                               label(value) { return (this.choices.find(c => c.value === value) || {}).name },
                               pick(value) { this.choice = value; this.open = false; this.search = ''; $wire.chooseParticipant(value); } }">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <h2 id="participant-heading" class="text-lg font-bold">{{ __('Who are you supporting?') }}</h2>
                    <template x-if="! open && choice">
                        <p class="flex flex-wrap items-center gap-2.5">
                            <span class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-success-line bg-success-bg px-4 font-bold text-success">{!! $icon['check'] !!}<span x-text="label(choice)"></span></span>
                            <button type="button" x-on:click="open = true; $nextTick(() => $refs.search.focus())" class="link-brick px-1">{{ __('Change') }}</button>
                        </p>
                    </template>
                </div>
                <div x-show="open" x-cloak>
                    <p class="mt-1 text-sm text-ink-soft">{{ __('Type the first name of the person, or choose the organization in general.') }}</p>
                    <label class="relative mt-4 block sm:max-w-sm">
                        <span class="sr-only">{{ __('Search a name') }}</span>
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center">{!! $icon['search'] !!}</span>
                        <input type="search" x-ref="search" x-model="search" autocomplete="off" placeholder="{{ __('Search a name') }}" class="field-input mt-0 pl-10 focus:pl-10">
                    </label>
                    {{-- The organization in general always comes first, outside the list of names --}}
                    <button type="button" x-on:click="pick(choices[0].value)" x-bind:aria-pressed="choice === choices[0].value"
                            x-bind:class="choice === choices[0].value ? 'bg-ink text-white' : 'bg-surface hover:bg-orange-tint'"
                            class="mt-3 flex min-h-12 w-full items-center justify-between gap-2 rounded-btn px-3.5 text-left text-[15px] font-bold transition-colors sm:max-w-sm">
                        <span x-text="choices[0].name"></span>
                        <span x-show="choice === choices[0].value">{!! $icon['check'] !!}</span>
                    </button>
                    <ul class="mt-2 sm:grid sm:grid-cols-2 sm:gap-x-6 lg:grid-cols-3" role="listbox" aria-labelledby="participant-heading">
                        <template x-for="item in visible" :key="item.value">
                            <li class="border-b border-line">
                                <button type="button" role="option" x-on:click="pick(item.value)" x-bind:aria-selected="choice === item.value"
                                        x-bind:class="choice === item.value ? 'bg-ink text-white' : 'hover:bg-orange-tint'"
                                        class="flex min-h-12 w-full items-center justify-between gap-2 rounded-btn px-3.5 text-left text-[15px] transition-colors">
                                    <span x-text="item.name"></span>
                                    <span x-show="choice === item.value">{!! $icon['check'] !!}</span>
                                </button>
                            </li>
                        </template>
                    </ul>
                    <p x-show="hidden > 0" class="mt-2 px-3.5 text-sm text-muted" x-text="@js(__('+ :count others, type a name')).replace(':count', hidden)"></p>
                    <p x-show="matches.length === 1 && search.trim() !== ''" class="mt-1 px-1 text-sm leading-relaxed text-ink-soft">{{ __('No participant with this name. You can choose the organization in general.') }}</p>
                </div>
            </section>
        @endif

        </div>

        {{-- Jump to a category; it follows the visitor down the page, edge to edge --}}
        @if ($sections->count() > 1)
            <nav class="sticky top-15 z-20 mt-8 border-b border-line bg-surface/95 backdrop-blur-sm sm:top-18" aria-label="{{ __('Categories') }}"
                 x-data="{ current: null }" x-on:category-seen.window="current = $event.detail; $nextTick(() => { const link = $refs.track.querySelector('[aria-current]'); if (link) { $refs.track.scrollTo({ left: link.offsetLeft - 16, behavior: 'smooth' }) } })">
                <div x-ref="track" class="wrap relative flex gap-2 overflow-x-auto py-2.5 [scrollbar-width:none]">
                @foreach ($sections as $section)
                    <a href="#categorie-{{ $section['category']->id }}" wire:key="nav-{{ $section['category']->id }}"
                       x-on:click="current = {{ $section['category']->id }}"
                       x-bind:aria-current="current === {{ $section['category']->id }} ? 'true' : null"
                       class="flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-full border-[1.5px] border-line bg-white px-4 text-sm font-semibold transition-colors hover:border-ink aria-[current]:border-ink aria-[current]:bg-ink aria-[current]:text-white">
                        {{ $section['category']->localized('name') }}
                    </a>
                @endforeach
                </div>
            </nav>
        @endif

        <div @class(['wrap space-y-16', 'mt-10' => $sections->count() > 1, 'mt-12' => $sections->count() <= 1])>
            @foreach ($sections as $section)
                <section id="categorie-{{ $section['category']->id }}" wire:key="category-{{ $section['category']->id }}" class="scroll-mt-40"
                         x-intersect.margin.-40%.0.-55%.0="$dispatch('category-seen', {{ $section['category']->id }})">
                    <div class="border-b border-line pb-3">
                        <h2 class="font-display text-h2-sm font-semibold sm:text-[2.75rem] sm:leading-[1.05]">{{ $section['category']->localized('name') }}</h2>
                        @if ($section['category']->localized('description'))
                            <p class="mt-1.5 max-w-[65ch] text-ink-soft">{{ $section['category']->localized('description') }}</p>
                        @endif
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5 2xl:grid-cols-4">
                        @foreach ($section['offers'] as $offer)
                            @php
                                $design = $offer->design;
                                $image = $design->getFirstMediaUrl('image', 'card');
                                $sizes = $offer->sizes->sortBy('position')->values();
                                $prices = $sizes->mapWithKeys(fn ($size) => [$size->id => $size->price_cents]);
                                $inCart = $lines->where('campaignDesign.id', $offer->id)->sum('quantity');
                                $priceRange = $prices->min() === $prices->max() ? Money::format($prices->min()) : Money::format($prices->min()).' – '.Money::format($prices->max());
                            @endphp
                            <article wire:key="offer-{{ $offer->id }}"
                                     aria-labelledby="offer-{{ $offer->id }}-name"
                                     x-data="{
                                        size: {{ $sizes->count() === 1 ? $sizes->first()->id : 'null' }}, flavour: '', qty: 1, added: false, needsFlavour: false, needsSize: false, requiresFlavour: {{ $offer->flavours->isNotEmpty() ? 'true' : 'false' }},
                                        prices: @js($prices),
                                        money(cents) { return new Intl.NumberFormat(@js(app()->getLocale() === 'fr' ? 'fr-CA' : 'en-CA'), { style: 'currency', currency: 'CAD' }).format(cents / 100) },
                                     }"
                                     class="flex flex-col overflow-hidden rounded-card bg-white">
                                <div class="relative aspect-[4/3] bg-white">
                                    @if ($image)
                                        <img src="{{ $image }}" alt="" loading="lazy" class="size-full object-contain p-3.5">
                                    @else
                                        {{-- No picture yet: a neutral placeholder, not another design's photo --}}
                                        <div class="absolute inset-2.5 flex flex-col items-center justify-center gap-2 rounded-btn bg-surface p-6 text-center text-muted">
                                            {!! $icon['cake'] !!}
                                            <span class="font-display text-xl font-semibold text-ink-soft">{{ $design->localized('name') }}</span>
                                        </div>
                                    @endif
                                    @if ($inCart > 0)
                                        <span class="absolute left-3 top-3 rounded-full bg-ink px-2.5 py-1 text-xs font-bold text-white">{{ trans_choice(':count in cart|:count in cart', $inCart, ['count' => $inCart]) }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col gap-3 px-4 pb-[18px] pt-4">
                                    <div>
                                        <h3 id="offer-{{ $offer->id }}-name" class="font-display text-h3 font-semibold">{{ $design->localized('name') }}</h3>
                                        <p class="mt-1 text-[15px] font-bold text-brick [font-variant-numeric:tabular-nums]" x-text="size ? money(prices[size]) : @js($priceRange)">{{ $priceRange }}</p>
                                        @if ($design->localized('description'))
                                            <p class="mt-1 line-clamp-2 text-sm leading-snug text-muted">{{ $design->localized('description') }}</p>
                                        @endif
                                    </div>

                                    <fieldset>
                                        <legend class="mb-2 text-xs font-bold uppercase tracking-[0.06em]" x-bind:class="needsSize ? 'text-error' : 'text-muted'">{{ __('Choose a size') }}</legend>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($sizes as $size)
                                                <label wire:key="size-{{ $offer->id }}-{{ $size->id }}">
                                                    <input type="radio" class="peer sr-only" name="size-{{ $offer->id }}" value="{{ $size->id }}" x-model.number="size" x-on:change="needsSize = false">
                                                    <span class="chip flex-col px-3 py-1.5 leading-[1.15]">
                                                        <span>{{ $size->localized('name') }}</span>
                                                        <span class="text-xs font-medium opacity-85 [font-variant-numeric:tabular-nums]">{{ Money::format($size->price_cents) }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @if ($sizes->contains(fn ($size) => filled($size->localized('servings'))))
                                            <p class="mt-2 text-[13px] text-muted">
                                                @foreach ($sizes as $size)
                                                    <span x-show="size === {{ $size->id }}" x-cloak>{{ $size->localized('servings') }}</span>
                                                @endforeach
                                            </p>
                                        @endif
                                        <p x-show="needsSize" x-cloak role="alert" class="mt-2 text-[13px] font-semibold text-error">{{ __('Pick a size first.') }}</p>
                                    </fieldset>

                                    @if ($offer->flavours->isNotEmpty())
                                        <fieldset>
                                            <legend class="mb-2 text-xs font-bold uppercase tracking-[0.06em]" x-bind:class="needsFlavour ? 'text-error' : 'text-muted'">{{ __('Choose a flavour') }}</legend>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($offer->flavours as $flavour)
                                                    <label wire:key="flavour-{{ $offer->id }}-{{ $flavour->id }}">
                                                        <input type="radio" class="peer sr-only" name="flavour-{{ $offer->id }}" value="{{ $flavour->id }}" x-model="flavour" x-on:change="needsFlavour = false">
                                                        <span class="chip">{{ $flavour->localized('name') }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <p x-show="needsFlavour" x-cloak role="alert" class="mt-2 text-[13px] font-semibold text-error">{{ __('Pick a flavour first.') }}</p>
                                        </fieldset>
                                    @endif

                                    <div class="mt-auto flex items-center gap-2 pt-1">
                                        <div class="stepper">
                                            <button type="button" x-on:click="qty = Math.max(1, qty - 1)" x-bind:disabled="qty <= 1" aria-label="{{ __('Fewer') }}">−</button>
                                            <input type="number" min="1" x-model.number="qty" class="w-7 border-0 bg-transparent p-0 text-center font-bold [appearance:textfield] [font-variant-numeric:tabular-nums] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none" aria-label="{{ __('Quantity') }}">
                                            <button type="button" x-on:click="qty++" aria-label="{{ __('More') }}">+</button>
                                        </div>
                                        <button type="button"
                                                @disabled($otherCampaign)
                                                x-on:click="needsSize = ! size; needsFlavour = requiresFlavour && ! flavour; if (needsSize || needsFlavour) { return; } $wire.add({{ $offer->id }}, size, flavour ? Number(flavour) : null, qty).then(() => { added = true; qty = 1; setTimeout(() => added = false, 1500) })"
                                                x-bind:class="added && '!bg-success !text-white'"
                                                class="btn-primary min-w-0 flex-1 px-3">
                                            <span x-show="! added" class="truncate">{{ __('Add') }}<span x-show="size" x-text="' · ' + money(prices[size] * Math.max(1, qty || 1))"></span></span>
                                            <span x-show="added" x-cloak class="inline-flex items-center gap-1.5" role="status">{{ __('Added') }} {!! $icon['check'] !!}</span>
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
            {{-- Desktop: checkout at the end of the list --}}
            <div class="mt-14 hidden justify-center lg:flex">
                <a href="{{ \App\Support\Storefront::route('checkout') }}" class="btn-secondary px-8">
                    {{ __('Checkout') }} · {{ Money::format($cart->totalCents()) }}
                </a>
            </div>
            {{-- Phones and tablets: a sticky bar keeps checkout one tap away --}}
            <div class="fixed inset-x-0 bottom-0 z-30 bg-white px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 shadow-bar lg:hidden">
                <a href="{{ \App\Support\Storefront::route('checkout') }}" class="btn-secondary w-full justify-between px-5">
                    <span>{{ __('Checkout') }} <span class="font-semibold text-white/70">· {{ trans_choice(':count item|:count items', $cart->itemCount(), ['count' => $cart->itemCount()]) }}</span></span>
                    <span>{{ Money::format($cart->totalCents()) }}</span>
                </a>
            </div>
        @endif
    @endif
</div>
