{{-- The order's items with their variant, then the subtotal, taxes and total under the Total column. --}}
@php
    use App\Support\Money;
    /** @var \App\Models\Order $order */
    $order = $getRecord();
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200 text-xs font-medium text-gray-500 dark:border-white/10 dark:text-gray-400">
                <th class="py-2 pe-4 text-start font-medium">{{ __('Item') }}</th>
                <th class="w-16 py-2 pe-4 text-end font-medium">{{ __('Qty') }}</th>
                <th class="w-28 py-2 pe-4 text-end font-medium">{{ __('Unit price') }}</th>
                <th class="w-28 py-2 text-end font-medium">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @foreach ($order->items as $item)
                <tr>
                    <td class="py-3 pe-4">
                        <div class="font-medium text-gray-950 dark:text-white">{{ $item->design?->localized('name') }}</div>
                        <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ collect([$item->design?->category?->localized('name'), $item->size?->localized('name'), $item->flavour?->localized('name')])->filter()->implode(' · ') }}
                        </div>
                    </td>
                    <td class="py-3 pe-4 text-end tabular-nums">{{ $item->quantity }}</td>
                    <td class="py-3 pe-4 text-end tabular-nums whitespace-nowrap">{{ Money::format($item->unit_price_cents) }}</td>
                    <td class="py-3 text-end font-medium tabular-nums whitespace-nowrap text-gray-950 dark:text-white">{{ Money::format($item->lineTotalCents()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <dl class="ms-auto mt-2 w-full max-w-64 border-t border-gray-200 pt-3 text-sm dark:border-white/10">
        <div class="flex justify-between py-1 text-gray-600 dark:text-gray-400">
            <dt>{{ __('Subtotal') }}</dt>
            <dd class="tabular-nums">{{ Money::format($order->subtotal_cents) }}</dd>
        </div>
        @forelse ($order->taxes as $tax)
            <div class="flex justify-between py-1 text-gray-600 dark:text-gray-400">
                <dt>{{ $tax->label() }}</dt>
                <dd class="tabular-nums">{{ Money::format($tax->amount_cents) }}</dd>
            </div>
        @empty
            <div class="flex justify-between py-1 text-gray-600 dark:text-gray-400">
                <dt>{{ __('Taxes') }}</dt>
                <dd class="tabular-nums">{{ Money::format($order->tax_cents) }}</dd>
            </div>
        @endforelse
        <div class="mt-2 flex justify-between border-t border-gray-200 pt-3 text-base font-bold text-gray-950 dark:border-white/10 dark:text-white">
            <dt>{{ __('Total') }}</dt>
            <dd class="tabular-nums">{{ Money::format($order->total_cents) }}</dd>
        </div>
    </dl>
</div>
