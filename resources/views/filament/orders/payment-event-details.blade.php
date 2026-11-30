{{-- One transaction's details: key fields from Stripe's response, then the raw JSON. --}}
@php
    /** @var \App\Models\PaymentEvent $event */
    $details = $event->details();
@endphp

<div class="space-y-5">
    @if ($details === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Stripe returned nothing for this event.') }}</p>
    @else
        <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
            @foreach ($details as $label => $value)
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="mt-0.5 break-all text-sm text-gray-950 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if ($event->payload)
        <details class="group rounded-xl bg-gray-50 dark:bg-white/5">
            <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-200">
                {{ __('Stripe\'s full response') }}
            </summary>
            <pre class="max-h-96 overflow-auto px-4 pb-4 font-mono text-xs leading-relaxed text-gray-700 dark:text-gray-300">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        </details>
    @endif
</div>
