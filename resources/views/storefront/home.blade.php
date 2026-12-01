@component('storefront.layout', ['title' => __('Fundraising campaigns').' · '.config('app.name'), 'fullBleed' => true])
    {{-- Hero: the promise on the left, the catalogue's own photos running to the right edge --}}
    <section class="bg-white" aria-labelledby="home-heading">
        <div @class(['grid', 'lg:min-h-[min(620px,calc(100svh-4.5rem))] lg:grid-cols-12' => $heroPhotos->isNotEmpty()])>
            <div @class([
                'flex flex-col justify-center px-4 py-10 sm:px-6 sm:py-14 lg:py-16',
                'lg:col-span-5 lg:pl-[max(2.5rem,calc((100vw-1440px)/2+2.5rem))] lg:pr-14' => $heroPhotos->isNotEmpty(),
                'wrap' => $heroPhotos->isEmpty(),
            ])>
                <h1 id="home-heading" class="max-w-[14ch] font-display text-[2.75rem] font-semibold leading-[0.98] tracking-[-0.01em] text-balance sm:text-6xl lg:text-[4.5rem]">{{ __('Order a cake, support a local organization.') }}</h1>
                <p class="mt-5 max-w-[46ch] text-lg leading-relaxed text-ink-soft">{{ __('Choose a campaign to support. Each cake you order helps the organization reach its goal.') }}</p>
                @if ($campaigns->isNotEmpty())
                    <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3">
                        <a href="#campagnes" class="btn-primary px-7">{{ __('See the campaigns') }}</a>
                        <p class="text-sm font-semibold text-muted">{{ trans_choice(':count campaign on now|:count campaigns on now', $campaigns->count(), ['count' => $campaigns->count()]) }}</p>
                    </div>
                @endif
            </div>

            @if ($heroPhotos->isNotEmpty())
                <div @class([
                    'grid gap-1 lg:col-span-7 lg:gap-1.5',
                    'grid-cols-3 lg:grid-cols-[2fr_1fr] lg:grid-rows-2' => $heroPhotos->count() === 3,
                    'grid-cols-2' => $heroPhotos->count() === 2,
                ])>
                    @foreach ($heroPhotos as $photo)
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" width="660" height="660"
                             @class([
                                 'aspect-square size-full object-cover lg:aspect-auto',
                                 'lg:row-span-2' => $loop->first && $heroPhotos->count() === 3,
                                 'max-h-[60vh] lg:max-h-none' => $heroPhotos->count() === 1,
                             ])
                             @if (! $loop->first) loading="lazy" @endif>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- How it works: a real sequence, so it is numbered --}}
        <div class="border-t border-line">
            <div class="wrap py-8 sm:py-10">
                <h2 class="sr-only">{{ __('How it works') }}</h2>
                <ol class="grid gap-6 sm:grid-cols-3 sm:gap-10">
                    @foreach ([
                        [__('Choose a campaign'), __('Find the school, club or troupe you want to support.')],
                        [__('Order online'), __('Pick your cakes and pay by card. Your confirmation arrives by email.')],
                        [__('Pick up at DQ'), __('Get your cakes at the store on the day you choose.')],
                    ] as [$stepTitle, $stepText])
                        <li class="flex gap-4">
                            <span class="font-display text-[2.75rem] font-semibold leading-[0.8] text-brick [font-variant-numeric:lining-nums]" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <p class="font-bold">{{ $stepTitle }}</p>
                                <p class="mt-1 text-[15px] leading-relaxed text-ink-soft">{{ $stepText }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section id="campagnes" class="scroll-mt-18 pb-16 pt-12 sm:pb-20 sm:pt-16" aria-labelledby="campaigns-heading">
        <div class="wrap">
            <h2 id="campaigns-heading" class="font-display text-h2-sm font-semibold sm:text-[2.75rem] sm:leading-[1.05]">{{ __('Campaigns on now') }}</h2>

            @if ($campaigns->isEmpty())
                <div class="mt-8 rounded-panel bg-white px-6 py-14 text-center sm:px-10">
                    <p class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('No campaign is on right now') }}</p>
                    <p class="mx-auto mt-3 max-w-md text-ink-soft">{{ __('Come back soon, or use the link your organization sent you.') }}</p>
                </div>
            @else
                <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    @foreach ($campaigns as $campaign)
                        @include('storefront.partials.campaign-card', ['campaign' => $campaign, 'headingTag' => 'h3'])
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- For groups who want their own campaign --}}
    <section class="border-t border-line bg-white" aria-labelledby="organize-cta-heading">
        <div class="wrap flex flex-col items-start gap-6 py-12 sm:py-16 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 id="organize-cta-heading" class="font-display text-h2-sm font-semibold sm:text-[2.75rem] sm:leading-[1.05]">{{ __('Your group is raising money?') }}</h2>
                <p class="mt-3 max-w-[56ch] text-lg leading-relaxed text-ink-soft">{{ __('Run your own cake campaign with your DQ store: no cost, no cash to handle, and a share of every sale for your group.') }}</p>
            </div>
            <a href="{{ \App\Support\Storefront::route('organize') }}" class="btn-primary shrink-0 px-7">{{ __('Organize a campaign') }}</a>
        </div>
    </section>
@endcomponent
