<?php

namespace App\Actions\Leads;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/** Staff's own follow-up notes on a lead (optional, free text). */
class SaveLeadNotes
{
    use AsAction;

    public function handle(User $actor, Lead $lead, ?string $notes): Lead
    {
        if (! $actor->can('update', $lead)) {
            throw new AuthorizationException(__('You are not allowed to manage campaign requests.'));
        }

        $notes = $notes === null || trim($notes) === '' ? null : trim($notes);

        Validator::make(['notes' => $notes], ['notes' => ['nullable', 'string', 'max:5000']])->validate();

        $lead->update(['notes' => $notes]);

        return $lead;
    }
}
