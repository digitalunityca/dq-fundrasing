@php
    use App\Support\Money;
    $pickupFormat = app()->getLocale() === 'fr' ? 'l j F Y' : 'l, F j, Y';
@endphp
<x-mail::message>
# {{ __('Thank you, :name!', ['name' => $order->customer->first_name]) }}

{{ __('Your order for the :organization campaign is paid and confirmed.', ['organization' => $campaign->organization->name]) }}

**{{ __('Order number') }}:** {{ $order->number }}<br>
**{{ __('Pickup') }}:** {{ ucfirst($order->pickup_date->translatedFormat($pickupFormat)) }}<br>
**{{ __('Where') }}:** {{ $store->name }}, {{ $store->full_address }}
@if ($store->localized('opening_hours'))
<br>**{{ __('Opening hours') }}:** {{ str_replace("\n", ' · ', $store->localized('opening_hours')) }}
@endif
@if ($order->participant)
<br>**{{ __('Participant supported') }}:** {{ $order->participant->publicName() }}
@endif
@if ($order->billingAddressLines())
<br>**{{ __('Billing address') }}:** {{ implode(', ', $order->billingAddressLines()) }}
@endif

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

@if ($store->localized('pickup_instructions'))
{{ $store->localized('pickup_instructions') }}
@endif

<x-mail::button :url="$orderUrl" color="primary">
{{ __('See my order') }}
</x-mail::button>

**{{ __('All sales are final.') }}** {{ __('No refunds or changes after payment.') }} {{ __('For any question, contact the store.') }}

{{ $store->name }}
@if ($store->phone)
<br>{{ $store->phone }}
@endif
@if ($store->contact_email)
<br>{{ $store->contact_email }}
@endif
</x-mail::message>
