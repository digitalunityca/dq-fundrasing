<x-mail::message>
{{ __('Hello :name,', ['name' => $organization->contact_name ?: $organization->name]) }}

{{ trans_choice('Here are the :count student code for the :campaign campaign (:organization).|Here are the :count student codes for the :campaign campaign (:organization).', $codeCount, ['count' => $codeCount, 'campaign' => $campaign->name, 'organization' => $organization->name]) }}

{{ __('Sales run from :start to :end at :url.', ['start' => $campaign->sale_starts_on->translatedFormat('j F Y'), 'end' => $campaign->sale_ends_on->translatedFormat('j F Y'), 'url' => $campaign->host()]) }}

**{{ __('In the attached ZIP file') }}**

- {{ __('the QR cards ready to print (PDF, 8 per page, cut along the dotted lines);') }}
- {{ __('the list of codes (CSV), to match each code with a student on your side;') }}
- {{ __('one QR image per code, named by the code (e.g. K7M2QP.png).') }}

{{ __('Give each student their own code. Families who scan it, or type the short link, order on the campaign page and the sale is credited to that student.') }}

{{ __('Thank you for your participation!') }}<br>
{{ $store?->name }}
@if ($store?->phone)
<br>{{ $store->phone }}
@endif
@if ($store?->contact_email)
<br>{{ $store->contact_email }}
@endif
</x-mail::message>
