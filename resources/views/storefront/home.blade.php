@component('storefront.layout', ['title' => __('Fundraising campaigns').' · '.config('app.name')])
    <section class="rounded-3xl bg-white p-6 sm:p-10">
        <h1 class="text-2xl font-bold sm:text-3xl">{{ __('Fundraising campaigns') }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ __('Choose a campaign to support. Each cake you order helps the organization reach its goal.') }}</p>
    </section>

    @if ($campaigns->isEmpty())
        <section class="mt-6 rounded-3xl bg-white p-8 text-center">
            <h2 class="text-xl font-bold">{{ __('No campaign is on right now') }}</h2>
            <p class="mt-2 text-muted">{{ __('Come back soon, or use the link your organization sent you.') }}</p>
        </section>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($campaigns as $campaign)
                @include('storefront.partials.campaign-card', ['campaign' => $campaign])
            @endforeach
        </ul>
    @endif
@endcomponent
