@php
    /** The campaign being viewed; null on the home page and content pages. */
    $campaign = app()->bound(\App\Models\Campaign::class) ? app(\App\Models\Campaign::class) : null;
    $organization = $campaign?->organization;
    $store = $campaign?->store;
    $logo = $campaign?->logoUrl();
    $otherLocale = app()->getLocale() === 'fr' ? 'en' : 'fr';
    $footerPages = \App\Models\Page::footerLinks();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#1e1e2c">
        <title>{{ $title ?? $organization?->name ?? config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
        @stack('head')
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-base text-ink antialiased selection:bg-orange-tint selection:text-ink">
        <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-btn focus:bg-white focus:px-4 focus:py-3 focus:font-bold">{{ __('Skip to content') }}</a>

        <header class="sticky top-0 z-30 bg-navy text-white">
            <div class="mx-auto flex h-15 max-w-[1440px] items-center gap-2.5 pl-3.5 pr-3 sm:h-18 sm:gap-3.5 sm:px-6 lg:px-10">
                @if ($campaign)
                    <a href="{{ \App\Support\Storefront::route('home') }}" title="{{ __('All campaigns') }}" class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3.5">
                        @if ($logo)
                            <span class="flex size-[34px] shrink-0 items-center justify-center overflow-hidden rounded-[9px] bg-white p-0.5 sm:size-[42px] sm:rounded-[10px]">
                                <img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain">
                            </span>
                        @endif
                        <span class="min-w-0 truncate text-sm font-bold sm:text-base">
                            {{ $organization->name }}<span class="hidden font-normal text-[#a9a9b8] md:inline"> · {{ $campaign->name }}</span>
                        </span>
                    </a>
                @else
                    <a href="{{ \App\Support\Storefront::route('home') }}" class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex shrink-0 rounded-lg bg-white px-1.5 py-1"><img src="{{ asset('images/dq-logo.png') }}" alt="DQ" class="h-6 w-auto sm:h-[30px]" width="46" height="30"></span>
                        <span class="font-bold sm:text-base">{{ __('Fundraising') }}</span>
                    </a>
                @endif

                <nav class="flex shrink-0 items-center gap-2" aria-label="{{ __('Language and cart') }}">
                    @unless ($campaign)
                        <a href="{{ \App\Support\Storefront::route('organize') }}"
                           @if (request()->routeIs('storefront.*.organize')) aria-current="page" @endif
                           class="hidden h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors hover:bg-white/10 aria-[current=page]:text-orange-light md:flex">{{ __('Organize a campaign') }}</a>
                    @endunless
                    <a href="{{ \App\Support\Storefront::alternateUrl($otherLocale) }}"
                       lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}"
                       class="flex h-11 min-w-11 items-center justify-center rounded-full border border-white/25 px-3 text-[13px] font-bold transition-colors hover:bg-white/10 sm:px-4 sm:text-sm sm:font-semibold">
                        <span class="sm:hidden" aria-hidden="true">{{ strtoupper($otherLocale) }}</span>
                        <span class="sr-only sm:not-sr-only">{{ $otherLocale === 'en' ? 'English' : 'Français' }}</span>
                    </a>
                    @if ($campaign)
                        <livewire:storefront.cart-badge :campaign="$campaign" />
                    @elseif ($cartCampaign = \App\Support\Cart::activeCampaign())
                        <livewire:storefront.cart-badge :campaign="$cartCampaign" :show-campaign="true" />
                    @endif
                </nav>
            </div>
        </header>

        {{-- Full-bleed pages (home, campaign) lay out their own edge-to-edge bands; the others sit in a reading column. --}}
        <main id="contenu" @class(['w-full flex-1', 'mx-auto max-w-6xl px-4 pb-14 pt-6 sm:px-6 sm:pt-10' => ! ($fullBleed ?? false)])>
            {{ $slot }}
        </main>

        <footer class="bg-navy text-white">
            @if ($store)
                <div class="wrap grid gap-8 py-10 text-sm leading-relaxed sm:grid-cols-3">
                    <div>
                        <p class="font-display text-2xl font-semibold leading-tight">{{ $store->name }}</p>
                        <p class="mt-1 text-[#d6d6de]">{{ $store->full_address }}</p>
                        @if ($store->map_url)
                            <a href="{{ $store->map_url }}" target="_blank" rel="noopener" class="mt-1 inline-flex min-h-11 items-center font-bold text-orange-light underline-offset-3 hover:underline">{{ __('Directions') }}</a>
                        @endif
                    </div>
                    <div>
                        <p class="font-bold">{{ __('Contact') }}</p>
                        @if ($store->phone)
                            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $store->phone) }}" class="inline-flex min-h-9 items-center underline-offset-3 hover:underline">{{ $store->phone }}</a></p>
                        @endif
                        @if ($store->contact_email)
                            <p><a href="mailto:{{ $store->contact_email }}" class="inline-flex min-h-9 items-center underline-offset-3 hover:underline">{{ $store->contact_email }}</a></p>
                        @endif
                    </div>
                    @if ($store->localized('opening_hours'))
                        <div>
                            <p class="font-bold">{{ __('Opening hours') }}</p>
                            <p class="mt-1 whitespace-pre-line text-[#d6d6de]">{{ $store->localized('opening_hours') }}</p>
                        </div>
                    @endif
                </div>
            @endif
            <div @class(['border-t border-white/12' => $store])>
                <div class="wrap flex flex-wrap items-center gap-x-6 gap-y-3 py-4 text-[13px]">
                    <span class="flex rounded-md bg-white px-1.5 py-[3px]"><img src="{{ asset('images/dq-logo.png') }}" alt="DQ" class="h-5 w-auto" width="31" height="20"></span>
                    <span>{{ __('All sales are final.') }}</span>
                    <nav class="flex flex-wrap gap-x-5 gap-y-1" aria-label="{{ __('Pages') }}">
                        <a href="{{ \App\Support\Storefront::route('organize') }}" class="inline-flex min-h-9 items-center text-orange-light underline-offset-3 hover:underline">{{ __('Organize a campaign') }}</a>
                        @foreach ($footerPages as $footerPage)
                            <a href="{{ $footerPage->url() }}" class="inline-flex min-h-9 items-center text-orange-light underline-offset-3 hover:underline">{{ $footerPage->localized('title') }}</a>
                        @endforeach
                    </nav>
                </div>
            </div>
        </footer>
        @stack('scripts')
    </body>
</html>
