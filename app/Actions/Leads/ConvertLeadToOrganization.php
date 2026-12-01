<?php

namespace App\Actions\Leads;

use App\Actions\Organizations\SaveOrganization;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates the organization a lead asked for (prefilled from the lead, as
 * edited by staff), marks the lead Converted and links the two both ways
 * (lead.organization_id, Organization::sourceLead). A lead converts once.
 */
class ConvertLeadToOrganization
{
    use AsAction;

    /**
     * @param  array{name: string, contact_name: string, contact_email?: ?string, contact_phone?: ?string, default_earned_percentage: float|int|string}  $data
     */
    public function handle(User $actor, Lead $lead, array $data): Organization
    {
        if (! $actor->can('update', $lead)) {
            throw new AuthorizationException(__('You are not allowed to manage campaign requests.'));
        }

        return DB::transaction(function () use ($actor, $lead, $data): Organization {
            $lead = Lead::query()->lockForUpdate()->findOrFail($lead->getKey());

            if ($lead->isConverted()) {
                throw ValidationException::withMessages(['lead' => __('This request is already converted.')]);
            }

            $organization = SaveOrganization::run($actor, $data);

            $lead->forceFill([
                'organization_id' => $organization->id,
                'status' => LeadStatus::Converted,
                'converted_at' => now(),
            ])->save();

            return $organization;
        });
    }

    /**
     * The organization form's starting values for a lead.
     *
     * @return array{name: string, contact_name: string, contact_email: string, contact_phone: string, default_earned_percentage: float}
     */
    public static function prefill(Lead $lead): array
    {
        return [
            'name' => $lead->organization_name,
            'contact_name' => $lead->contact_name,
            'contact_email' => $lead->email,
            'contact_phone' => $lead->phone,
            'default_earned_percentage' => config('platform.default_organization_earned_percentage'),
        ];
    }
}
