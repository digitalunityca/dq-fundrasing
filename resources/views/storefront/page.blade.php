@component('storefront.layout', ['title' => $page->localized('title').' · '.$campaign->organization->name])
    <article class="mx-auto max-w-3xl rounded-3xl bg-white p-6 sm:p-10">
        <a href="{{ route('storefront.home') }}" class="text-sm text-muted hover:text-ink">← {{ __('Back to the cakes') }}</a>
        <h1 class="mt-3 text-2xl font-bold sm:text-3xl">{{ $page->localized('title') }}</h1>
        <div class="page-content mt-6">{!! $page->renderedBody() !!}</div>
    </article>
@endcomponent
