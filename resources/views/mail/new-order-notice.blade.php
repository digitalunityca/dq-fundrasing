@php
    use App\Support\Money;
@endphp
<x-mail::message>
# {{ __('New order :number', ['number' => $order->number]) }}

**{{ __('Campaign') }}:** {{ $campaign->organization->name }} · {{ $campaign->name }}<br>
**{{ __('Pickup') }}:** {{ ucfirst($order->pickup_date->translatedFormat('l j F Y')) }}<br>
**{{ __('Buyer') }}:** {{ $order->buyerName() }} · {{ $order->buyer_phone }}<br>
**{{ __('Student code') }}:** {{ $order->student?->code ?? ($order->typed_student_code ? $order->typed_student_code.' ('.__('not recognized').')' : __('none')) }}

<x-mail::table>
| {{ __('Item') }} | {{ __('Qty') }} | {{ __('Total') }} |
|:--|:-:|--:|
@foreach ($order->items as $item)
| {{ $item->description() }} | {{ $item->quantity }} | {{ Money::format($item->lineTotalCents()) }} |
@endforeach
| **{{ __('Total') }}** | | **{{ Money::format($order->total_cents) }}** |
</x-mail::table>
</x-mail::message>
