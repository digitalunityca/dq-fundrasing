<?php

namespace App\Actions\Schools;

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a school. A Manager can only place a school in, or
 * move it between, stores they run.
 */
class SaveSchool
{
    use AsAction;

    /**
     * @param  array{store_id: int|string, name: string, contact_name?: ?string, contact_email?: ?string, contact_phone?: ?string, default_earned_percentage: float|int|string}  $data
     */
    public function handle(User $actor, array $data, ?School $school = null): School
    {
        $school ??= new School;

        if ($school->exists && ! $actor->canAccessStore($school->store_id)) {
            throw new AuthorizationException(__('This school belongs to a store you do not manage.'));
        }

        if (! $actor->canAccessStore((int) $data['store_id'])) {
            throw new AuthorizationException(__('You can only add schools to your own stores.'));
        }

        $school->fill($data)->save();

        return $school;
    }
}
