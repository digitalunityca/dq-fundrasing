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
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title ?? $organization?->name ?? config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-surface font-sans text-ink antialiased">
        <header class="sticky top-0 z-30 bg-navy text-white">
            <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:gap-4 sm:px-6">
                @if ($campaign)
                <a href="{{ \App\Support\Storefront::route('home') }}" title="{{ __('All campaigns') }}" class="flex min-w-0 items-center gap-3">
                    @if ($logo)
                        <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1 sm:size-11">
                            <img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain">
                        </span>
                    @endif
                    <span class="min-w-0">
                        <span class="line-clamp-2 text-sm font-semibold leading-tight sm:line-clamp-1">{{ $organization->name }}</span>
                        <span class="hidden truncate text-xs text-white/60 sm:block">{{ $campaign->name }}</span>
                    </span>
                </a>
                @else
                <a href="{{ \App\Support\Storefront::route('home') }}" class="text-base font-bold">{{ config('app.name') }}</a>
                @endif

                <nav class="ml-auto flex shrink-0 items-center gap-2">
                    <a href="{{ \App\Support\Storefront::alternateUrl($otherLocale) }}"
                       lang="{{ $otherLocale }}"
                       aria-label="{{ $otherLocale === 'en' ? 'English' : 'Français' }}"
                       class="flex min-h-10 items-center rounded-full px-3 text-xs font-semibold text-white/80 ring-1 ring-white/20 transition hover:bg-white/10 hover:text-white">
                        <span class="sm:hidden">{{ strtoupper($otherLocale) }}</span>
                        <span class="hidden sm:inline">{{ $otherLocale === 'en' ? 'English' : 'Français' }}</span>
                    </a>
                    @if ($campaign)
                        <livewire:storefront.cart-badge :campaign="$campaign" />
                    @elseif ($cartCampaign = \App\Support\Cart::activeCampaign())
                        <livewire:storefront.cart-badge :campaign="$cartCampaign" :show-campaign="true" />
                    @endif
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
            {{ $slot }}
        </main>

        @if ($store)
        <footer class="mt-10 border-t border-line bg-white">
            <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 text-sm text-muted sm:grid-cols-3 sm:px-6">
                <div>
                    <p class="font-semibold text-ink">{{ $store->name }}</p>
                    <p>{{ $store->full_address }}</p>
                    @if ($store->map_url)
                        <a href="{{ $store->map_url }}" target="_blank" rel="noopener" class="text-orange-deep hover:underline">{{ __('Directions') }}</a>
                    @endif
                </div>
                <div>
                    <p class="font-semibold text-ink">{{ __('Contact') }}</p>
                    @if ($store->phone)
                        <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $store->phone) }}" class="hover:text-ink">{{ $store->phone }}</a></p>
                    @endif
                    @if ($store->contact_email)
                        <p><a href="mailto:{{ $store->contact_email }}" class="hover:text-ink">{{ $store->contact_email }}</a></p>
                    @endif
                </div>
                @if ($store->localized('opening_hours'))
                    <div>
                        <p class="font-semibold text-ink">{{ __('Opening hours') }}</p>
                        <p class="whitespace-pre-line">{{ $store->localized('opening_hours') }}</p>
                    </div>
                @endif
            </div>
        </footer>
        @endif
        <div class="border-t border-line bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-muted sm:px-6">
                <span>{{ __('All sales are final.') }}</span>
                @if ($footerPages->isNotEmpty())
                    <nav class="flex flex-wrap gap-x-4 gap-y-1" aria-label="{{ __('Pages') }}">
                        @foreach ($footerPages as $footerPage)
                            <a href="{{ $footerPage->url() }}" class="hover:text-ink hover:underline">{{ $footerPage->localized('title') }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
