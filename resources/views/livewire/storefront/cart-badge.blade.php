@php
    $campaignLabel = $campaign->organization->name.' · '.$campaign->name;
@endphp
<div class="group relative">
    <a href="{{ \App\Support\Storefront::route('checkout', ['campaignSlug' => $campaign->slug]) }}"
       aria-label="{{ $showCampaign ? __('Cart for :campaign', ['campaign' => $campaignLabel]) : __('Cart') }}"
       @if ($showCampaign) aria-describedby="cart-campaign" @endif
       class="relative inline-flex min-h-10 items-center gap-2 rounded-full bg-orange px-3 text-xs font-semibold sm:px-4 text-navy transition hover:bg-orange-light">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
        @if ($count > 0)
            <span class="rounded-full bg-navy px-1.5 text-[11px] leading-5 text-white">{{ $count }}</span>
            <span>{{ \App\Support\Money::format($totalCents) }}</span>
        @else
            <span class="hidden sm:inline">{{ __('Cart') }}</span>
        @endif
    </a>
    @if ($showCampaign)
        {{-- Which campaign the cart is for: on hover or keyboard focus --}}
        <div id="cart-campaign" role="tooltip"
             class="pointer-events-none invisible absolute right-0 top-full z-40 mt-2 w-64 rounded-xl bg-white p-3 text-left text-xs text-ink opacity-0 shadow-lg ring-1 ring-line transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
            <span class="block text-muted">{{ __('Cart for') }}</span>
            <span class="mt-0.5 block font-semibold">{{ $campaignLabel }}</span>
        </div>
    @endif
</div>
