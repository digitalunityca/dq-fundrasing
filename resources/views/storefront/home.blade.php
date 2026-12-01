@php
    use App\Support\Storefront;
    $dayMonth = fn ($date) => $date->translatedFormat(app()->getLocale() === 'fr' ? 'j F' : 'F j');
@endphp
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
                @php($logo = $campaign->logoUrl())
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
                            <h2 class="font-semibold leading-snug">{{ $campaign->name }}</h2>
                            <p class="text-sm text-muted">{{ $campaign->organization->name }}</p>
                        </div>
                    </div>
                    <p class="mt-4 text-sm text-muted">{{ __('Ends on :date', ['date' => $dayMonth($campaign->sale_ends_on)]) }}</p>
                    <a href="{{ $campaign->url(app()->getLocale()) }}" class="mt-4 rounded-xl bg-orange px-4 py-2.5 text-center text-sm font-semibold text-navy transition hover:bg-orange-light">
                        {{ __('Support') }}<span class="sr-only"> · {{ $campaign->organization->name }}, {{ $campaign->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endcomponent
