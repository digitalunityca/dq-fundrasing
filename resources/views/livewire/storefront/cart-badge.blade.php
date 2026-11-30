<a href="{{ route('storefront.checkout') }}" class="relative inline-flex items-center gap-2 rounded-full bg-orange px-4 py-1.5 text-xs font-semibold text-navy transition hover:bg-orange-light">
    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
    @if ($count > 0)
        <span class="rounded-full bg-navy px-1.5 text-[11px] leading-5 text-white">{{ $count }}</span>
        <span>{{ \App\Support\Money::format($totalCents) }}</span>
    @else
        {{ __('Cart') }}
    @endif
</a>
