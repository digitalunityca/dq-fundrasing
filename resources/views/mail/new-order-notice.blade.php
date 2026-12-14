@php
    use App\Support\Money;
@endphp
<x-mail::message>
# {{ __('New order :number', ['number' => $order->number]) }}

**{{ __('Campaign') }}:** {{ $campaign->organization->name }} · {{ $campaign->name }}<br>
**{{ __('Pickup') }}:** {{ ucfirst($order->pickup_date->translatedFormat('l j F Y')) }}<br>
**{{ __('Buyer') }}:** {{ $order->customer->name() }} · {{ $order->customer->phone }}<br>
@if ($order->billingAddressLines())
**{{ __('Billing address') }}:** {{ implode(', ', $order->billingAddressLines()) }}<br>
@endif
**{{ __('Participant') }}:** {{ $order->participant?->name ?? __('General') }}

<x-mail::table>
| {{ __('Item') }} | {{ __('Qty') }} | {{ __('Total') }} |
|:--|:-:|--:|
@foreach ($order->items as $item)
| {{ $item->description() }} | {{ $item->quantity }} | {{ Money::format($item->lineTotalCents()) }} |
@endforeach
@if ($order->taxes->isNotEmpty())
| {{ __('Subtotal') }} | | {{ Money::format($order->subtotal_cents) }} |
@foreach ($order->taxes as $tax)
| {{ $tax->label() }} | | {{ Money::format($tax->amount_cents) }} |
@endforeach
@endif
| **{{ __('Total') }}** | | **{{ Money::format($order->total_cents) }}** |
</x-mail::table>
</x-mail::message>
