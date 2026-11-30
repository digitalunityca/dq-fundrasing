<?php

namespace App\Actions\Schools;

use App\Models\School;
use App\Models\User;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Rules\UniqueSchoolName;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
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

        // Authorize first, so a Manager can't probe another store's school names.
        if ($school->exists && ! $actor->canAccessStore($school->store_id)) {
            throw new AuthorizationException(__('This school belongs to a store you do not manage.'));
        }

        if (filled($data['store_id'] ?? null) && ! $actor->canAccessStore((int) $data['store_id'])) {
            throw new AuthorizationException(__('You can only add schools to your own stores.'));
        }

        if (array_key_exists('contact_email', $data)) {
            $data['contact_email'] = Text::email($data['contact_email']);
        }

        Validator::make($data, [
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u', new UniqueSchoolName($data['store_id'] ?? null, $school)],
            'contact_name' => ['nullable', 'string', 'max:255', new PersonName],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30', new PhoneNumber],
            'default_earned_percentage' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ], [
            'name.regex' => __('The school name must contain letters.'),
        ])->validate();

        $school->fill($data)->save();

        return $school;
    }
}
