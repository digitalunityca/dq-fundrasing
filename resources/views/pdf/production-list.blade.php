{{-- Printable production list for one store and pickup day. $list comes from BuildProductionList. --}}
@php
    use App\Support\Money;
    $date = $list['date'];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Production list') }} · {{ $list['store']->name }}</title>
    <style>
        @page { size: letter; margin: 0.55in; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #1e1e2c; }
        h1 { font-size: 15pt; margin: 0; }
        h2 { font-size: 10.5pt; margin: 18pt 0 6pt; }
        .muted { color: #6b6e80; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.4pt; color: #6b6e80; border-bottom: 1pt solid #1e1e2c; padding: 4pt 6pt; }
        td { padding: 4pt 6pt; border-bottom: 0.5pt solid #e2e3e8; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .qty { font-size: 12pt; font-weight: bold; }
        .ref { font-family: DejaVu Sans Mono, monospace; font-weight: bold; }
        tr.total td { font-weight: bold; border-top: 1pt solid #1e1e2c; border-bottom: none; }
        .box { display: inline-block; width: 9pt; height: 9pt; border: 1pt solid #1e1e2c; }
        .orders { page-break-before: always; }
    </style>
</head>
<body>
    <h1>{{ __('Production list') }}</h1>
    <div class="muted" style="margin-top: 3pt">
        <strong style="color: #1e1e2c">{{ $list['store']->name }}</strong>
        · {{ __('Pickup date') }} : {{ ucfirst($date->translatedFormat('l')) }} {{ $date->format('d/m/Y') }}
        · {{ __('Generated on :date', ['date' => now()->format('d/m/Y H:i')]) }}
    </div>

    <h2>{{ __('Cakes to make') }}</h2>
    @if ($list['lines']->isEmpty())
        <p class="muted">{{ __('No paid order to pick up on this day.') }}</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Design') }}</th>
                    <th>{{ __('Size') }}</th>
                    <th>{{ __('Flavour') }}</th>
                    <th class="num">{{ __('Quantity') }}</th>
                    <th class="num">{{ __('Done') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($list['lines'] as $line)
                    <tr>
                        <td class="muted">{{ $line['category'] }}</td>
                        <td><strong>{{ $line['design'] }}</strong></td>
                        <td>{{ $line['size'] }}</td>
                        <td>{{ $line['flavour'] ?? '—' }}</td>
                        <td class="num qty">{{ $line['quantity'] }}</td>
                        <td class="num"><span class="box"></span></td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="4">{{ __('Total') }}</td>
                    <td class="num qty">{{ $list['cakes_count'] }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    @if ($list['orders']->isNotEmpty())
        <div class="orders">
            <h2>{{ __('Pickup list') }} · {{ trans_choice(':count order|:count orders', $list['orders']->count(), ['count' => $list['orders']->count()]) }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Order') }}</th>
                        <th>{{ __('Buyer') }}</th>
                        <th>{{ __('Items') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th class="num">{{ __('Picked up') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($list['orders'] as $order)
                        <tr>
                            <td class="ref">{{ $order->reference() }}</td>
                            <td>{{ $order->customer->name() }}<br><span class="muted">{{ $order->customer->phone }}</span></td>
                            <td>
                                @foreach ($order->items as $item)
                                    {{ $item->quantity }} × {{ $item->design->localized('name') }} · {{ $item->size->localized('name') }}@if ($item->flavour) · {{ $item->flavour->localized('name') }}@endif<br>
                                @endforeach
                            </td>
                            <td class="muted">{{ $order->campaign->organization?->name }}</td>
                            <td class="num">@if ($order->status === \App\Enums\OrderStatus::PickedUp) ✓ @else <span class="box"></span> @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</body>
</html>
