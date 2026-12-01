<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Moves a lead along by hand (New, Contacted, Qualified, Lost). Converted
 * is only reached by turning it into an organization, and a converted lead
 * keeps that status.
 */
class ChangeLeadStatus
{
    use AsAction;

    public function handle(User $actor, Lead $lead, LeadStatus $status): Lead
    {
        if (! $actor->can('update', $lead)) {
            throw new AuthorizationException(__('You are not allowed to manage campaign requests.'));
        }

        if ($lead->isConverted()) {
            throw ValidationException::withMessages(['status' => __('This request is already an organization; its status can no longer change.')]);
        }

        if ($status === LeadStatus::Converted) {
            throw ValidationException::withMessages(['status' => __('Use “Convert to organization” to mark a request converted.')]);
        }

        $lead->update(['status' => $status]);

        return $lead;
    }
}
