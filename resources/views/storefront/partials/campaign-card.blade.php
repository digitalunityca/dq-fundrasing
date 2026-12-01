{{-- One campaign selling today, as listed on the home page. Expects $campaign; $headingTag defaults to h2. The whole card is clickable; the button is its visible label. --}}
@php($dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j'))
@php($logo = $campaign->logoUrl())
@php($headingTag = $headingTag ?? 'h2')
<li class="group relative flex flex-col overflow-hidden rounded-card bg-white transition-shadow hover:shadow-pop">
    {{-- The organization's logo on its own stage; school crests are often small, so it is never stretched --}}
    @if ($logo)
        <div class="flex h-32 items-center justify-center border-b border-line px-8 sm:h-44">
            <img src="{{ $logo }}" alt="" loading="lazy" class="max-h-20 max-w-[70%] sm:max-h-24 object-contain transition-transform duration-300 ease-out group-hover:scale-[1.04]">
        </div>
    @else
        {{-- Without a logo: the organization's first letter --}}
        <div class="flex h-32 items-center justify-center bg-orange-tint sm:h-44" aria-hidden="true">
            <span class="font-display text-[5.5rem] font-semibold leading-none text-brick">{{ mb_substr($campaign->organization->name, 0, 1) }}</span>
        </div>
    @endif
    <div class="flex flex-1 flex-col gap-4 p-5">
        <div>
            <{{ $headingTag }} class="font-display text-[1.625rem] font-semibold leading-[1.08] text-balance">
                <a href="{{ $campaign->url(app()->getLocale()) }}" class="after:absolute after:inset-0 after:rounded-card focus-visible:outline-none">{{ $campaign->organization->name }}</a>
            </{{ $headingTag }}>
            <p class="mt-1.5 text-sm font-semibold text-brick">{{ $campaign->name }}</p>
        </div>
        <div class="mt-auto flex items-center justify-between gap-3">
            <p class="text-sm text-muted">{{ __('Ends on :date', ['date' => $dayMonth($campaign->sale_ends_on)]) }}</p>
            <span class="btn-primary pointer-events-none px-5 group-has-[a:focus-visible]:outline-2 group-has-[a:focus-visible]:outline-offset-2 group-has-[a:focus-visible]:outline-ink group-has-[a:focus-visible]:shadow-[0_0_0_6px_var(--color-orange)]" aria-hidden="true">{{ __('Support') }}</span>
        </div>
    </div>
</li>
