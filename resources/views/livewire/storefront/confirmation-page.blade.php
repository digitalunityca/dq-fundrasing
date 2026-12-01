@php
    use App\Support\Money;
    $pickupFormat = app()->getLocale() === 'fr' ? 'l j F Y' : 'l, F j, Y';
@endphp
<div @unless ($isPaid) wire:poll.3s="refreshStatus" @endunless class="mx-auto max-w-2xl">
    <section class="rounded-3xl bg-white p-6 sm:p-8">
        @if ($isPaid)
            <div class="flex size-12 items-center justify-center rounded-full bg-emerald-50 text-2xl text-emerald-600">✓</div>
            <h1 class="mt-4 text-2xl font-bold">{{ __('Thank you, :name!', ['name' => $order->buyer_first_name]) }}</h1>
            <p class="mt-1 text-muted">{{ __('Your order is confirmed. A confirmation was sent to :email.', ['email' => $order->buyer_email]) }}</p>
        @else
            <div class="flex size-12 items-center justify-center rounded-full bg-orange/15">
                <span class="size-5 animate-spin rounded-full border-2 border-orange border-t-transparent"></span>
            </div>
            <h1 class="mt-4 text-2xl font-bold">{{ __('Payment pending') }}</h1>
            <p class="mt-1 text-muted">{{ __('We are waiting for the payment confirmation. This page updates by itself.') }}</p>
        @endif

        <dl class="mt-6 grid gap-4 rounded-2xl bg-surface p-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-muted">{{ __('Order number') }}</dt>
                <dd class="mt-0.5 font-mono text-base font-bold tracking-wider">{{ $order->number }}</dd>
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
            @if ($order->student)
                <div class="sm:col-span-2">
                    <dt class="text-muted">{{ __('Student supported') }}</dt>
                    <dd class="mt-0.5"><span class="font-mono font-semibold tracking-wider">{{ $order->student->code }}</span> · {{ $campaign->organization->name }}</dd>
                </div>
            @endif
        </dl>

        @if ($store->localized('pickup_instructions'))
            <p class="mt-4 whitespace-pre-line text-sm text-muted">{{ $store->localized('pickup_instructions') }}</p>
        @endif

        <ul class="mt-6 divide-y divide-line">
            @foreach ($order->items as $item)
                <li wire:key="item-{{ $item->id }}" class="flex justify-between gap-3 py-3 text-sm">
                    <span>
                        <span class="font-medium">{{ $item->quantity }} × {{ $item->design->localized('name') }}</span>
                        <span class="block text-xs text-muted">{{ collect([$item->size->localized('name'), $item->flavour?->localized('name')])->filter()->implode(' · ') }}</span>
                    </span>
                    <span class="font-medium">{{ Money::format($item->lineTotalCents()) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="space-y-1 border-t border-line pt-4 text-sm">
            <div class="flex justify-between text-muted"><dt>{{ __('Subtotal') }}</dt><dd>{{ Money::format($order->subtotal_cents) }}</dd></div>
            <div class="flex justify-between text-muted"><dt>{{ __('Taxes') }}</dt><dd>{{ Money::format($order->tax_cents) }}</dd></div>
            <div class="flex justify-between pt-1 text-base font-bold"><dt>{{ __('Total') }}</dt><dd>{{ Money::format($order->total_cents) }}</dd></div>
        </dl>

        <p class="mt-6 text-xs text-muted">
            <strong class="text-ink">{{ __('All sales are final.') }}</strong> {{ __('No refunds or changes after payment.') }}
            @if ($policy = \App\Models\Page::policy())<a href="{{ $policy->url() }}" class="underline underline-offset-2">{{ $policy->localized('title') }}</a>@endif
        </p>
    </section>
</div>
