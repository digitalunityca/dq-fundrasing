@component('storefront.layout', ['title' => $page->localized('title').' · '.config('app.name')])
    <article class="mx-auto max-w-3xl rounded-panel bg-white px-5 py-7 sm:px-12 sm:py-12">
        <a href="{{ \App\Support\Storefront::route('home') }}" class="-ml-1 inline-flex min-h-11 items-center gap-1.5 px-1 text-[15px] font-semibold text-ink hover:text-brick">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>{{ __('All campaigns') }}
        </a>
        <h1 class="mt-3 font-display text-display-sm font-semibold text-balance sm:text-[2.75rem] sm:leading-[1.05]">{{ $page->localized('title') }}</h1>
        <div class="page-content mt-6 max-w-[68ch]">{!! $page->renderedBody() !!}</div>
    </article>
@endcomponent
