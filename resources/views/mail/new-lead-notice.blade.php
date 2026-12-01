<x-mail::message>
# {{ __('New campaign request') }}

**{{ __('Organization') }}:** {{ $lead->organization_name }}<br>
**{{ __('Type of group') }}:** {{ $lead->group_type->getLabel() }}<br>
**{{ __('City') }}:** {{ $lead->city }}<br>
**{{ __('Contact') }}:** {{ $lead->contact_name }} · {{ $lead->phone }} · {{ $lead->email }}<br>
@if ($lead->expected_participants)
**{{ __('Expected participants') }}:** {{ $lead->expected_participants }}<br>
@endif
@if ($lead->desired_period)
**{{ __('Desired period') }}:** {{ $lead->desired_period }}<br>
@endif
**{{ __('Language') }}:** {{ $lead->locale === 'en' ? 'English' : 'Français' }}

@if ($lead->message)
<x-mail::panel>
{{ $lead->message }}
</x-mail::panel>
@endif

<x-mail::button :url="$url">
{{ __('Open the request') }}
</x-mail::button>
</x-mail::message>
