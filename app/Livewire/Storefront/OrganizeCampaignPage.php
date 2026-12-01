<?php

namespace App\Livewire\Storefront;

use App\Actions\Leads\SubmitLead;
use App\Enums\GroupType;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The public "Organize a campaign" page (/organiser-une-campagne,
 * /en/organize-a-campaign): how a DQ campaign works, then a short request
 * form that creates a lead for the team to follow up.
 */
#[Layout('storefront.layout')]
class OrganizeCampaignPage extends Component
{
    public string $organizationName = '';

    public string $groupType = '';

    public string $city = '';

    public string $contactName = '';

    public string $email = '';

    public string $phone = '';

    public string $expectedParticipants = '';

    public string $desiredPeriod = '';

    public string $message = '';

    public string $turnstileToken = '';

    /** Set once the request is sent: the form gives way to the thank-you note. */
    #[Locked]
    public bool $sent = false;

    /** The component's properties and the action's field names. */
    private const array FIELDS = [
        'organizationName' => 'organization_name',
        'groupType' => 'group_type',
        'city' => 'city',
        'contactName' => 'contact_name',
        'email' => 'email',
        'phone' => 'phone',
        'expectedParticipants' => 'expected_participants',
        'desiredPeriod' => 'desired_period',
        'message' => 'message',
    ];

    public function updated(string $property): void
    {
        if (! array_key_exists($property, self::FIELDS)) {
            return;
        }

        $this->{$property} = trim($this->{$property});
        $this->validateOnly($property);
    }

    public function submit(): void
    {
        foreach (array_keys(self::FIELDS) as $property) {
            $this->{$property} = trim($this->{$property});
        }

        // The fields first: a mistake there keeps the robot check as it is.
        $this->validate(Arr::except($this->rules(), 'turnstileToken'));

        // Then the robot check, which spends the token: the widget hands out a new one.
        try {
            $this->validateOnly('turnstileToken');
        } finally {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');
        }

        $data = [];

        foreach (self::FIELDS as $property => $field) {
            $data[$field] = $this->{$property};
        }

        SubmitLead::run($data, app()->getLocale());

        $this->reset(array_keys(self::FIELDS));
        $this->sent = true;
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        $rules = [];

        foreach (SubmitLead::rules() as $field => $fieldRules) {
            $rules[array_search($field, self::FIELDS, true)] = $fieldRules;
        }

        $rules['turnstileToken'] = ['required', new Turnstile(request()->ip())];

        return $rules;
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'organizationName.regex' => __('The organization name must contain letters.'),
            'city.regex' => __('Enter a city.'),
            'groupType.required' => __('Choose the type of group.'),
            'groupType.enum' => __('Choose the type of group.'),
            'expectedParticipants.integer' => __('Enter a number of people, e.g. 25.'),
            'expectedParticipants.between' => __('Enter a number of people, e.g. 25.'),
            'turnstileToken.required' => __('Please confirm you are not a robot.'),
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'organizationName' => __('organization name'),
            'groupType' => __('type of group'),
            'city' => __('city'),
            'contactName' => __('your name'),
            'email' => __('email'),
            'phone' => __('phone'),
            'expectedParticipants' => __('number of participants'),
            'desiredPeriod' => __('desired period'),
            'message' => __('message'),
        ];
    }

    public function render(): View
    {
        return view('livewire.storefront.organize-campaign-page', [
            'groupTypes' => GroupType::options(),
        ])->title(__('Organize a campaign').' · '.config('app.name'));
    }
}
