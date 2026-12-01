<?php

namespace App\Actions\Campaigns;

use App\Mail\QrArchiveMail;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Emails the QR archive to the organization's contact, in French. The mail is
 * queued and the archive built when it goes out. Returns the address.
 */
class SendQrArchiveToOrganization
{
    use AsAction;

    /** @param  list<int>|null  $studentIds  only these codes of the campaign; all of them when null */
    public function handle(User $actor, Campaign $campaign, ?array $studentIds = null): string
    {
        if (! $actor->can('manageStudents', $campaign)) {
            throw new AuthorizationException(__('You are not allowed to manage the student codes of this campaign.'));
        }

        $email = $campaign->organization?->contact_email;

        if (blank($email)) {
            throw ValidationException::withMessages(['organization' => __('The organization has no contact email. Add one on the organization first.')]);
        }

        if (! $campaign->students()->when($studentIds !== null, fn ($query) => $query->whereKey($studentIds))->exists()) {
            throw ValidationException::withMessages(['students' => __('Generate the student codes first.')]);
        }

        Mail::to($email, $campaign->organization->contact_name)
            ->locale('fr')
            ->queue(new QrArchiveMail($campaign, $studentIds));

        return $email;
    }
}
