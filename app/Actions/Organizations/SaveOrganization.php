<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\User;
use App\Rules\NotTaken;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates an organization. Organizations aren't tied to a store:
 * each campaign picks its own.
 */
class SaveOrganization
{
    use AsAction;

    /**
     * @param  array{name: string, contact_name: string, contact_email?: ?string, contact_phone?: ?string, default_earned_percentage: float|int|string}  $data
     */
    public function handle(User $actor, array $data, ?Organization $organization = null): Organization
    {
        $organization ??= new Organization;

        if (! $actor->can($organization->exists ? 'update' : 'create', $organization->exists ? $organization : Organization::class)) {
            throw new AuthorizationException(__('You are not allowed to manage organizations.'));
        }

        if (array_key_exists('contact_email', $data)) {
            $data['contact_email'] = Text::email($data['contact_email']);
        }

        Validator::make($data, [
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u', NotTaken::organizationName($organization)],
            'contact_name' => ['required', 'string', 'max:255', new PersonName],
            'contact_email' => ['nullable', 'string', 'email:rfc,dns', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30', new PhoneNumber],
            'default_earned_percentage' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ], [
            'name.regex' => __('The organization name must contain letters.'),
        ])->validate();

        $organization->fill($data)->save();

        return $organization;
    }
}
