{{-- One campaign selling today, as listed on the home page. Expects $campaign; $headingTag defaults to h2. --}}
@php($dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j'))
@php($logo = $campaign->logoUrl())
@php($headingTag = $headingTag ?? 'h2')
<li class="flex flex-col rounded-2xl bg-white p-5">
    <div class="flex items-center gap-4">
        <span class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-surface p-1.5">
            @if ($logo)
                <img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain">
            @else
                <span class="text-xl font-bold text-navy/60" aria-hidden="true">{{ mb_substr($campaign->organization->name, 0, 1) }}</span>
            @endif
        </span>
        <div class="min-w-0">
            <{{ $headingTag }} class="font-semibold leading-snug">{{ $campaign->name }}</{{ $headingTag }}>
            <p class="text-sm text-muted">{{ $campaign->organization->name }}</p>
        </div>
    </div>
    <p class="mt-4 text-sm text-muted">{{ __('Ends on :date', ['date' => $dayMonth($campaign->sale_ends_on)]) }}</p>
    <a href="{{ $campaign->url(app()->getLocale()) }}" class="mt-4 rounded-xl bg-orange px-4 py-2.5 text-center text-sm font-semibold text-navy transition hover:bg-orange-light">
        {{ __('Support') }}<span class="sr-only"> · {{ $campaign->organization->name }}, {{ $campaign->name }}</span>
    </a>
</li>
