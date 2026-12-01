@php
    $campaignLabel = $campaign->organization->name.' · '.$campaign->name;
    $bag = '<svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
@endphp
<div class="group relative">
    <a href="{{ \App\Support\Storefront::route('checkout', ['campaignSlug' => $campaign->slug]) }}"
       aria-label="{{ $showCampaign ? __('Cart for :campaign', ['campaign' => $campaignLabel]) : __('Cart') }}{{ $count > 0 ? ', '.trans_choice(':count item|:count items', $count, ['count' => $count]).', '.\App\Support\Money::format($totalCents) : '' }}"
       @if ($showCampaign) aria-describedby="cart-campaign" @endif
       @class([
           'flex h-11 items-center justify-center gap-2 rounded-full text-sm font-bold transition-colors [font-variant-numeric:tabular-nums]',
           'bg-orange px-3.5 text-ink hover:bg-orange-light active:bg-orange-press sm:px-[18px]' => $count > 0,
           'w-11 border border-white/25 text-white hover:bg-white/10' => $count === 0,
       ])>
        {!! $bag !!}
        @if ($count > 0)
            <span aria-hidden="true">{{ $count }}<span class="hidden sm:inline"> · {{ \App\Support\Money::format($totalCents) }}</span></span>
        @endif
    </a>
    @if ($showCampaign)
        {{-- Which campaign the cart is for: on hover or keyboard focus --}}
        <div id="cart-campaign" role="tooltip"
             class="pointer-events-none invisible absolute right-0 top-full z-40 mt-3 w-max max-w-72 rounded-[10px] bg-white px-3.5 py-2.5 text-left text-[13px] text-ink opacity-0 shadow-pop transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
            {{ __('Cart for') }} <b>{{ $campaignLabel }}</b>
        </div>
    @endif
</div>
