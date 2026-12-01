<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Participants are part of their campaign: whoever can change the campaign
 * adds, renames and removes them. Names can be fixed at any time; one with
 * orders can't be removed.
 */
class ParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Participant $participant): bool
    {
        return $user->can('update', $participant->campaign);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Participant $participant): bool
    {
        return $user->can('update', $participant->campaign);
    }

    /** A participant with orders stays, so the report per participant never changes. */
    public function delete(User $user, Participant $participant): bool|Response
    {
        if (! $user->can('update', $participant->campaign)) {
            return false;
        }

        return $participant->orders()->exists()
            ? Response::deny(__('A participant with orders can\'t be removed. Rename them instead.'))
            : true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, Participant $participant): bool
    {
        return $user->can('update', $participant->campaign);
    }

    public function restoreAny(User $user): bool
    {
        return true;
    }

    public function forceDelete(User $user, Participant $participant): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
