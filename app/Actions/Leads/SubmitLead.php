<?php

namespace App\Actions\Leads;

use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Enums\Role;
use App\Mail\NewLeadNotice;
use App\Models\Lead;
use App\Models\User;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Saves a campaign request from the public "Organize a campaign" page and
 * tells the team (in French) by email. The robot check happens in the form.
 */
class SubmitLead
{
    use AsAction;

    /**
     * @param  array{organization_name: string, contact_name: string, email: string, phone: string, city: string, group_type: string, expected_participants?: int|string|null, desired_period?: ?string, message?: ?string}  $data
     */
    public function handle(array $data, string $locale): Lead
    {
        $data = self::normalize($data);

        $validated = Validator::make($data, self::rules())->validate();

        $lead = Lead::create([
            ...$validated,
            'locale' => in_array($locale, config('platform.locales'), true) ? $locale : 'fr',
            'status' => LeadStatus::New,
        ]);

        $recipients = self::recipients();

        if ($recipients !== []) {
            Mail::to($recipients)->locale('fr')->queue(new NewLeadNotice($lead));
        }

        return $lead;
    }

    /**
     * Trims and formats what was typed, as the form shows it back.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        foreach (['organization_name', 'contact_name', 'city', 'desired_period'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = Text::name($data[$field]);
            }
        }

        if (array_key_exists('email', $data)) {
            $data['email'] = Text::email($data['email']);
        }

        if (array_key_exists('phone', $data)) {
            $data['phone'] = Text::phone($data['phone']);
        }

        foreach (['message', 'expected_participants'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = is_string($data[$field]) && trim($data[$field]) === '' ? null : (is_string($data[$field]) ? trim($data[$field]) : $data[$field]);
            }
        }

        return $data;
    }

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255', 'regex:/\pL/u'],
            'contact_name' => ['required', 'string', 'max:255', new PersonName],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255'],
            'phone' => ['required', 'string', 'max:30', new PhoneNumber],
            'city' => ['required', 'string', 'max:120', 'regex:/\pL/u'],
            'group_type' => ['required', Rule::enum(GroupType::class)],
            'expected_participants' => ['nullable', 'integer', 'between:1,10000'],
            'desired_period' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return list<string> */
    private static function recipients(): array
    {
        $configured = Text::email(config('platform.leads_notification_email'));

        if ($configured !== null && $configured !== '') {
            return [$configured];
        }

        return User::query()->whereHas('roles', fn (Builder $roles) => $roles->where('name', Role::SuperAdmin->value))->pluck('email')->filter()->values()->all();
    }
}
