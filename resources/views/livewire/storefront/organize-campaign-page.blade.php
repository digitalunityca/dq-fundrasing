@php
    $input = 'field-input';
    $label = 'field-label';
    $error = 'field-error';
    $required = '<span class="text-brick" aria-hidden="true">*</span>';
    $optional = '<span class="font-normal text-muted">('.e(__('optional')).')</span>';
    $check = '<svg class="mt-0.5 size-5 shrink-0 text-success" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    $chevron = '<svg class="size-5 shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
@endphp
<div>
    {{-- Hero: who it's for and the promise, with the request one click away --}}
    <section class="rounded-panel bg-white px-5 py-10 sm:px-12 sm:py-14" aria-labelledby="organize-heading">
        <p class="eyebrow">{{ __('Fundraising with DQ') }}</p>
        <h1 id="organize-heading" class="mt-3 max-w-[18ch] font-display text-[2.5rem] font-semibold leading-[1] text-balance sm:text-6xl">{{ __('Fund your project with DQ cakes.') }}</h1>
        <p class="mt-5 max-w-[58ch] text-lg leading-relaxed text-ink-soft">{{ __('School trip, sports team, choir or community group: run an online cake sale with your local DQ store. Your supporters order and pay online, pick up at the store, and your group earns a share of every sale.') }}</p>
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="#demande" class="btn-primary px-7">{{ __('Request a campaign') }}</a>
            <a href="#fonctionnement" class="btn-quiet">{{ __('How it works') }}</a>
        </div>
    </section>

    {{-- Why: what the group doesn't have to do --}}
    <section class="mt-12 sm:mt-16" aria-labelledby="benefits-heading">
        <h2 id="benefits-heading" class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('Why choose a DQ campaign?') }}</h2>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ([
                [__('No cost, no stock'), __('Nothing to buy up front and no boxes to store. Cakes are made by the store for each order.')],
                [__('No cash to handle'), __('Supporters pay by card on your campaign page. You never collect money or chase payments.')],
                [__('Pickup at the store'), __('Each buyer picks up their cake at the DQ store on the day they choose, during the pickup period you set.')],
                [__('Every seller counts'), __('Add your participants: buyers choose who they support, and you see the sales of each person.')],
                [__('A page in your colours'), __('Your campaign gets its own page with your logo, your message and a link that is easy to share.')],
                [__('A share of every sale'), __('Your group earns a percentage of the sales, agreed before the campaign starts, paid once it ends.')],
            ] as [$benefitTitle, $benefitText])
                <li class="flex gap-3 rounded-card bg-white p-5 sm:p-6">
                    {!! $check !!}
                    <div>
                        <h3 class="font-bold">{{ $benefitTitle }}</h3>
                        <p class="mt-1 text-[15px] leading-relaxed text-ink-soft">{{ $benefitText }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- How: a real sequence, so it is numbered --}}
    <section id="fonctionnement" class="mt-12 scroll-mt-24 sm:mt-16" aria-labelledby="steps-heading">
        <h2 id="steps-heading" class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('How it works') }}</h2>
        <ol class="mt-6 grid gap-x-10 gap-y-7 rounded-panel bg-white px-5 py-8 sm:grid-cols-2 sm:px-10 lg:grid-cols-4">
            @foreach ([
                [__('Send your request'), __('Tell us about your group with the form below. It takes two minutes.')],
                [__('Plan it together'), __('We call you to choose the store, the sale and pickup dates, the cakes offered and your participants.')],
                [__('Share your page'), __('Send your campaign link to family, friends and colleagues. Orders and payments happen online.')],
                [__('Pick up and collect'), __('Buyers get their cakes at the store. After the campaign, you receive the report and your share.')],
            ] as [$stepTitle, $stepText])
                <li class="flex gap-4">
                    <span class="font-display text-[2.75rem] font-semibold leading-[0.8] text-brick [font-variant-numeric:lining-nums]" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div>
                        <h3 class="font-bold">{{ $stepTitle }}</h3>
                        <p class="mt-1 text-[15px] leading-relaxed text-ink-soft">{{ $stepText }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Request form --}}
    <section id="demande" class="mt-12 grid scroll-mt-24 gap-8 sm:mt-16 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-12" aria-labelledby="request-heading">
        <div>
            <h2 id="request-heading" class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('Request a campaign') }}</h2>
            <p class="mt-3 max-w-[46ch] leading-relaxed text-ink-soft">{{ __('Leave us your details and a few words about your project. Someone from the team will contact you shortly to plan your campaign.') }}</p>
            <ul class="mt-6 space-y-3 text-[15px]">
                @foreach ([__('No commitment: the request is free.'), __('We help you set up everything.'), __('Your details are only used to contact you about your campaign.')] as $promise)
                    <li class="flex gap-2.5">{!! $check !!}<span>{{ $promise }}</span></li>
                @endforeach
            </ul>
        </div>

        <div class="rounded-panel bg-white p-5 sm:p-8">
            @if ($sent)
                <div class="py-6 text-center sm:py-10" role="status">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-success-bg text-success">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <h3 class="mt-5 font-display text-h3 font-semibold">{{ __('Thank you, your request is sent!') }}</h3>
                    <p class="mx-auto mt-3 max-w-[42ch] leading-relaxed text-ink-soft">{{ __('We will contact you shortly to plan your campaign together.') }}</p>
                    <a href="{{ \App\Support\Storefront::route('home') }}" class="btn-quiet mt-7">{{ __('See the campaigns on now') }}</a>
                </div>
            @else
                <form wire:submit="submit" novalidate>
                    <p class="text-[13px] text-muted">{!! $required !!} {{ __('Required') }}</p>
                    <div class="mt-4 grid gap-x-4 gap-y-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="organizationName" class="{{ $label }}">{{ __('Organization name') }} {!! $required !!}</label>
                            <input id="organizationName" type="text" wire:model.live.blur="organizationName" autocomplete="organization" placeholder="{{ __('e.g. Laurier School parents committee') }}"
                                   required aria-required="true" @error('organizationName') aria-invalid="true" aria-describedby="organizationName-error" @enderror class="{{ $input }}">
                            @error('organizationName') <span id="organizationName-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="groupType" class="{{ $label }}">{{ __('Type of group') }} {!! $required !!}</label>
                            <select id="groupType" wire:model.live="groupType" required aria-required="true"
                                    @error('groupType') aria-invalid="true" aria-describedby="groupType-error" @enderror class="{{ $input }}">
                                <option value="" disabled>{{ __('Choose…') }}</option>
                                @foreach ($groupTypes as $value => $groupTypeLabel)
                                    <option value="{{ $value }}">{{ $groupTypeLabel }}</option>
                                @endforeach
                            </select>
                            @error('groupType') <span id="groupType-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="city" class="{{ $label }}">{{ __('City') }} {!! $required !!}</label>
                            <input id="city" type="text" wire:model.live.blur="city" autocomplete="address-level2"
                                   required aria-required="true" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror class="{{ $input }}">
                            @error('city') <span id="city-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        @foreach ([
                            ['contactName', __('Your name'), 'text', 'name', '', ''],
                            ['phone', __('Phone'), 'tel', 'tel', '(514) 555-0123', '(999) 999-9999'],
                        ] as [$field, $fieldLabel, $type, $autocomplete, $placeholder, $mask])
                            <div wire:key="field-{{ $field }}">
                                <label for="{{ $field }}" class="{{ $label }}">{{ $fieldLabel }} {!! $required !!}</label>
                                <input id="{{ $field }}" type="{{ $type }}" wire:model.live.blur="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                       @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                                       @if ($mask) x-mask="{{ $mask }}" inputmode="tel" @endif
                                       required aria-required="true"
                                       @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror class="{{ $input }}">
                                @error($field) <span id="{{ $field }}-error" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                        @endforeach

                        <div class="sm:col-span-2">
                            <label for="email" class="{{ $label }}">{{ __('Email') }} {!! $required !!}</label>
                            <input id="email" type="email" wire:model.live.blur="email" autocomplete="email" placeholder="{{ __('name@example.com') }}"
                                   required aria-required="true" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="{{ $input }}">
                            @error('email') <span id="email-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="expectedParticipants" class="{{ $label }}">{{ __('Number of participants') }} {!! $optional !!}</label>
                            <input id="expectedParticipants" type="text" inputmode="numeric" wire:model.live.blur="expectedParticipants" placeholder="{{ __('e.g. 25') }}"
                                   @error('expectedParticipants') aria-invalid="true" aria-describedby="expectedParticipants-error" @enderror class="{{ $input }}">
                            @error('expectedParticipants') <span id="expectedParticipants-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="desiredPeriod" class="{{ $label }}">{{ __('Desired period') }} {!! $optional !!}</label>
                            <input id="desiredPeriod" type="text" wire:model.live.blur="desiredPeriod" placeholder="{{ __('e.g. spring 2027') }}"
                                   @error('desiredPeriod') aria-invalid="true" aria-describedby="desiredPeriod-error" @enderror class="{{ $input }}">
                            @error('desiredPeriod') <span id="desiredPeriod-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="message" class="{{ $label }}">{{ __('Tell us about your project') }} {!! $optional !!}</label>
                            <textarea id="message" rows="4" wire:model.live.blur="message" placeholder="{{ __('What are you raising money for? Any question?') }}"
                                      @error('message') aria-invalid="true" aria-describedby="message-error" @enderror class="{{ $input }} py-3 focus:py-[11px]"></textarea>
                            @error('message') <span id="message-error" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-6" wire:key="turnstile" wire:ignore
                         x-data="{ id: null, render() { if (this.id !== null || ! window.turnstile) { return; } this.id = turnstile.render(this.$refs.widget, { sitekey: @js(config('services.turnstile.site_key')), language: @js(app()->getLocale()), callback: (token) => this.$wire.turnstileToken = token, 'expired-callback': () => this.$wire.turnstileToken = '' }); } }"
                         x-init="render(); window.addEventListener('turnstile-ready', () => render(), { once: true })"
                         x-on:turnstile-reset.window="id !== null && turnstile.reset(id)">
                        <div x-ref="widget"></div>
                    </div>
                    @error('turnstileToken') <p class="{{ $error }} mt-3" role="alert">{{ $message }}</p> @enderror

                    <button type="submit" class="btn-primary mt-6 w-full sm:w-auto sm:px-8" wire:loading.attr="aria-busy" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">{{ __('Send my request') }}</span>
                        <span wire:loading wire:target="submit" class="inline-flex items-center gap-2.5"><span class="size-[18px] animate-dqspin rounded-full border-[2.5px] border-ink/25 border-t-ink"></span>{{ __('One moment…') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </section>

    {{-- FAQ --}}
    <section class="mt-12 sm:mt-16" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="font-display text-h2-sm font-semibold sm:text-h2">{{ __('Frequently asked questions') }}</h2>
        <div class="mt-6 divide-y divide-line rounded-panel bg-white px-5 sm:px-8">
            @foreach ([
                [__('Who can organize a campaign?'), __('Schools and parents committees, school trips, sports teams, choirs, troupes, community and charitable organizations: any group raising money for a project.')],
                [__('Does it cost anything?'), __('No. There are no fees and nothing to buy up front. Your group earns a share of the paid orders.')],
                [__('How long does a campaign last?'), __('You choose. We set the sale period and the pickup period together with the store, to fit your calendar.')],
                [__('Who handles orders and payments?'), __('Everything happens online: buyers choose their cakes, pay by card and receive their confirmation by email. You don\'t handle any money.')],
                [__('How do buyers get their cakes?'), __('They pick them up at the participating DQ store, on the day they chose when ordering, during the pickup period.')],
                [__('Can we see who sold what?'), __('Yes. Buyers choose the participant they support, and the report shows the sales of each participant and of the group.')],
                [__('When do we receive our share?'), __('Once the campaign is over, we send you the final report and pay the amount earned to the organization.')],
            ] as [$question, $answer])
                <details class="group py-1" @if ($loop->first) open @endif>
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-3 font-bold [&::-webkit-details-marker]:hidden">
                        {{ $question }} {!! $chevron !!}
                    </summary>
                    <p class="max-w-[68ch] pb-5 leading-relaxed text-ink-soft">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-6 text-ink-soft">{{ __('Another question?') }} <a href="#demande" class="link-brick">{{ __('Write to us with the form') }}</a></p>
    </section>
</div>

@push('scripts')
    <script>window.onTurnstileLoad = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad" async defer></script>
@endpush
