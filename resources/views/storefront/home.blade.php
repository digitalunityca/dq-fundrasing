@component('storefront.layout', ['title' => __('Fundraising campaigns').' · '.config('app.name')])
    <section class="max-w-3xl pb-8 pt-2 sm:pb-10 sm:pt-4">
        <h1 class="font-display text-display-sm font-semibold text-balance sm:text-display">{{ __('Fundraising campaigns') }}</h1>
        <p class="mt-3 max-w-2xl text-lg leading-relaxed text-ink-soft">{{ __('Choose a campaign to support. Each cake you order helps the organization reach its goal.') }}</p>
    </section>

    @if ($campaigns->isEmpty())
        <section class="rounded-panel bg-white px-6 py-12 text-center sm:px-10">
            <h2 class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('No campaign is on right now') }}</h2>
            <p class="mx-auto mt-3 max-w-md text-ink-soft">{{ __('Come back soon, or use the link your organization sent you.') }}</p>
        </section>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($campaigns as $campaign)
                @include('storefront.partials.campaign-card', ['campaign' => $campaign])
            @endforeach
        </ul>
    @endif
@endcomponent
