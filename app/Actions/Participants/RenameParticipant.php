<?php

namespace App\Actions\Participants;

use App\Models\Participant;
use App\Models\User;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/** Fixes a participant's name; past orders stay credited to them. */
class RenameParticipant
{
    use AsAction;

    public function handle(User $actor, Participant $participant, ?string $name): Participant
    {
        if (! $actor->can('update', $participant)) {
            throw new AuthorizationException(__('You are not allowed to manage the participants of this campaign.'));
        }

        $name = Text::name($name);

        Validator::make(['name' => $name], [
            'name' => ['required', 'string', 'max:'.AddParticipants::MAX_NAME_LENGTH],
        ])->validate();

        $isTaken = $participant->campaign->participants()
            ->whereKeyNot($participant->getKey())
            ->pluck('name')
            ->contains(fn (string $other): bool => AddParticipants::key($other) === AddParticipants::key($name));

        if ($isTaken) {
            throw ValidationException::withMessages(['name' => __('This campaign already has a participant with this name.')]);
        }

        $participant->update(['name' => $name]);

        return $participant;
    }
}
