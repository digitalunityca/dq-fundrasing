@php
    use App\Support\AdminDates;
    use App\Support\Money;
    $list = $this->getProductionList();
@endphp

<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @if ($list)
        <x-filament::section
            :heading="__('Cakes to make')"
            :description="trans_choice(':count cake for :date|:count cakes for :date', $list['cakes_count'], ['count' => $list['cakes_count'], 'date' => $list['date']->translatedFormat('l') . ' ' . $list['date']->format(AdminDates::DATE)])"
            icon="heroicon-o-cake"
        >
            @if ($list['lines']->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('No paid order to pick up on this day.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-white/10 dark:text-gray-400">
                                <th class="py-2 pe-4 font-medium">{{ __('Category') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Design') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Size') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Flavour') }}</th>
                                <th class="py-2 text-right font-medium">{{ __('Quantity') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($list['lines'] as $line)
                                <tr>
                                    <td class="py-2 pe-4 text-gray-500 dark:text-gray-400">{{ $line['category'] }}</td>
                                    <td class="py-2 pe-4 font-medium text-gray-950 dark:text-white">{{ $line['design'] }}</td>
                                    <td class="py-2 pe-4">{{ $line['size'] }}</td>
                                    <td class="py-2 pe-4">{{ $line['flavour'] ?? '—' }}</td>
                                    <td class="py-2 text-right text-base font-semibold text-gray-950 dark:text-white">{{ $line['quantity'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-gray-300 dark:border-white/20">
                                <td colspan="4" class="py-2 pe-4 font-semibold">{{ __('Total') }}</td>
                                <td class="py-2 text-right text-base font-bold">{{ $list['cakes_count'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-filament::section>

        @if ($list['orders']->isNotEmpty())
            <x-filament::section
                :heading="__('Pickup list')"
                :description="trans_choice(':count order|:count orders', $list['orders']->count(), ['count' => $list['orders']->count()])"
                icon="heroicon-o-shopping-bag"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-white/10 dark:text-gray-400">
                                <th class="py-2 pe-4 font-medium">{{ __('Order') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Buyer') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Items') }}</th>
                                <th class="py-2 pe-4 font-medium">{{ __('Organization') }}</th>
                                <th class="py-2 pe-4 text-right font-medium">{{ __('Total') }}</th>
                                <th class="py-2 text-right font-medium">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($list['orders'] as $order)
                                <tr class="align-top">
                                    <td class="py-2 pe-4 font-mono font-semibold">{{ $order->reference() }}</td>
                                    <td class="py-2 pe-4">
                                        <div class="font-medium text-gray-950 dark:text-white">{{ $order->customer->name() }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $order->customer->phone }}</div>
                                    </td>
                                    <td class="py-2 pe-4">
                                        @foreach ($order->items as $item)
                                            <div>{{ $item->quantity }} × {{ $item->design->localized('name') }} · {{ $item->size->localized('name') }}@if ($item->flavour) · {{ $item->flavour->localized('name') }}@endif</div>
                                        @endforeach
                                    </td>
                                    <td class="py-2 pe-4 text-gray-500 dark:text-gray-400">{{ $order->campaign->organization?->name }}</td>
                                    <td class="py-2 pe-4 text-right whitespace-nowrap">{{ Money::format($order->total_cents) }}</td>
                                    <td class="py-2 text-right">
                                        <x-filament::badge :color="$order->status === \App\Enums\OrderStatus::PickedUp ? 'success' : 'warning'" class="inline-flex">
                                            {{ $order->status === \App\Enums\OrderStatus::PickedUp ? __('Picked up') : __('To pick up') }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
