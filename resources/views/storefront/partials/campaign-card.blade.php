{{-- One campaign selling today, as listed on the home page. Expects $campaign; $headingTag defaults to h2. The whole card is clickable; the button is its visible label. --}}
@php($dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j'))
@php($logo = $campaign->logoUrl())
@php($headingTag = $headingTag ?? 'h2')
<li class="group relative flex flex-col gap-4 rounded-card bg-white p-5 transition-shadow hover:shadow-pop">
    <div class="flex items-center gap-3.5">
        @if ($logo)
            <span class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-[14px] bg-surface p-1">
                <img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain">
            </span>
        @else
            {{-- Without a logo: the organization's first letter, orange on navy --}}
            <span class="flex size-16 shrink-0 items-center justify-center rounded-[14px] bg-navy font-display text-[34px] font-semibold text-orange" aria-hidden="true">{{ mb_substr($campaign->organization->name, 0, 1) }}</span>
        @endif
        <div class="min-w-0">
            <{{ $headingTag }} class="font-display text-2xl font-semibold leading-[1.1] text-balance">
                <a href="{{ $campaign->url(app()->getLocale()) }}" class="after:absolute after:inset-0 after:rounded-card focus-visible:outline-none">{{ $campaign->organization->name }}</a>
            </{{ $headingTag }}>
            <p class="mt-1 text-sm font-semibold text-brick">{{ $campaign->name }}</p>
        </div>
    </div>
    <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-3.5">
        <p class="text-sm text-muted">{{ __('Ends on :date', ['date' => $dayMonth($campaign->sale_ends_on)]) }}</p>
        <span class="btn-primary pointer-events-none px-5 group-has-[a:focus-visible]:outline-2 group-has-[a:focus-visible]:outline-offset-2 group-has-[a:focus-visible]:outline-ink group-has-[a:focus-visible]:shadow-[0_0_0_6px_var(--color-orange)]" aria-hidden="true">{{ __('Support') }}</span>
    </div>
</li>
