@php
    use App\Support\Money;
    $pickupFormat = app()->getLocale() === 'fr' ? 'l j F Y' : 'l, F j, Y';
@endphp
<div @unless ($isPaid) wire:poll.3s="refreshStatus" @endunless class="mx-auto max-w-2xl">
    <section class="rounded-panel bg-white p-6 sm:p-10">
        @if ($isPaid)
            <div class="flex size-14 items-center justify-center rounded-full bg-success-bg text-success"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div>
            <h1 class="mt-5 font-display text-display-sm font-semibold text-balance sm:text-[2.75rem] sm:leading-[1.05]">{{ __('Thank you, :name!', ['name' => $order->customer->first_name]) }}</h1>
            <p class="mt-3 text-ink-soft" role="status">{{ __('Your order is confirmed. A confirmation was sent to :email.', ['email' => $order->customer->email]) }}</p>
        @else
            <div class="flex size-14 items-center justify-center rounded-full bg-orange-tint">
                <span class="size-6 animate-dqspin rounded-full border-[2.5px] border-orange/30 border-t-orange-press"></span>
            </div>
            <h1 class="mt-5 font-display text-display-sm font-semibold sm:text-[2.75rem] sm:leading-[1.05]">{{ __('Payment pending') }}</h1>
            <p class="mt-3 text-ink-soft" role="status">{{ __('We are waiting for the payment confirmation. This page updates by itself.') }}</p>
        @endif

        <dl class="mt-7 grid gap-x-6 gap-y-5 rounded-card bg-surface p-5 text-sm sm:grid-cols-2 sm:p-6">
            <div>
                <dt class="text-muted">{{ __('Order number') }}</dt>
                <dd class="mt-0.5 font-mono text-lg font-bold tracking-wider">{{ $order->number }}</dd>
            </div>
            <div>
                <dt class="text-muted">{{ __('Pickup') }}</dt>
                <dd class="mt-0.5 font-semibold">{{ ucfirst($order->pickup_date->translatedFormat($pickupFormat)) }}</dd>
            </div>
            <div>
                <dt class="text-muted">{{ __('Where') }}</dt>
                <dd class="mt-0.5">{{ $store->name }}<br>{{ $store->full_address }}</dd>
            </div>
            @if ($store->localized('opening_hours'))
                <div>
                    <dt class="text-muted">{{ __('Opening hours') }}</dt>
                    <dd class="mt-0.5 whitespace-pre-line">{{ $store->localized('opening_hours') }}</dd>
                </div>
            @endif
            @if ($order->participant)
                <div class="sm:col-span-2">
                    <dt class="text-muted">{{ __('Participant supported') }}</dt>
                    <dd class="mt-0.5">{{ $order->participant->publicName() }} · {{ $campaign->organization->name }}</dd>
                </div>
            @endif
        </dl>

        @if ($store->localized('pickup_instructions'))
            <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $store->localized('pickup_instructions') }}</p>
        @endif

        <ul class="mt-7 divide-y divide-line border-t border-line">
            @foreach ($order->items as $item)
                <li wire:key="item-{{ $item->id }}" class="flex justify-between gap-3 py-3 text-sm">
                    <span>
                        <span class="font-bold">{{ $item->quantity }} × {{ $item->design->localized('name') }}</span>
                        <span class="block text-[13px] text-muted">{{ collect([$item->size->localized('name'), $item->flavour?->localized('name')])->filter()->implode(' · ') }}</span>
                    </span>
                    <span class="font-bold [font-variant-numeric:tabular-nums]">{{ Money::format($item->lineTotalCents()) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="space-y-1.5 border-t border-line pt-4 text-sm [font-variant-numeric:tabular-nums]">
            <div class="flex justify-between text-muted"><dt>{{ __('Subtotal') }}</dt><dd>{{ Money::format($order->subtotal_cents) }}</dd></div>
            @forelse ($order->taxes as $tax)
                <div class="flex justify-between text-muted"><dt>{{ $tax->label() }}</dt><dd>{{ Money::format($tax->amount_cents) }}</dd></div>
            @empty
                <div class="flex justify-between text-muted"><dt>{{ __('Taxes') }}</dt><dd>{{ Money::format($order->tax_cents) }}</dd></div>
            @endforelse
            <div class="flex justify-between border-t border-line pt-2.5 text-[17px] font-bold"><dt>{{ __('Total') }}</dt><dd>{{ Money::format($order->total_cents) }}</dd></div>
        </dl>

        <p class="mt-7 text-[13px] leading-relaxed text-ink-soft">
            <strong class="text-ink">{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
            @if ($policy = \App\Models\Page::policy())<a href="{{ $policy->url() }}" class="font-semibold text-brick underline underline-offset-3">{{ $policy->localized('title') }}</a>@endif
        </p>
    </section>
</div>
