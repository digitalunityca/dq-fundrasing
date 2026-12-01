<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\User;
use App\Rules\NotTaken;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Support\Text;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates an organization. A Manager can only place an organization in, or
 * move it between, stores they run, and no one can move an organization once it
 * has a campaign.
 */
class SaveOrganization
{
    use AsAction;

    /**
     * @param  array{store_id: int|string, name: string, contact_name: string, contact_email?: ?string, contact_phone?: ?string, default_earned_percentage: float|int|string}  $data
     */
    public function handle(User $actor, array $data, ?Organization $organization = null): Organization
    {
        $organization ??= new Organization;

        // Authorize first, so a Manager can't probe another store's organization names.
        if ($organization->exists && ! $actor->canAccessStore($organization->store_id)) {
            throw new AuthorizationException(__('This organization belongs to a store you do not manage.'));
        }

        if (filled($data['store_id'] ?? null) && ! $actor->canAccessStore((int) $data['store_id'])) {
            throw new AuthorizationException(__('You can only add organizations to your own stores.'));
        }

        $isStoreLocked = $organization->isStoreLocked();

        if ($isStoreLocked && blank($data['store_id'] ?? null)) {
            $data['store_id'] = $organization->store_id;
        }

        if (array_key_exists('contact_email', $data)) {
            $data['contact_email'] = Text::email($data['contact_email']);
        }

        Validator::make($data, [
            'store_id' => ['required', 'integer', 'exists:stores,id', function (string $attribute, mixed $value, Closure $fail) use ($isStoreLocked, $organization): void {
                if ($isStoreLocked && (int) $value !== $organization->store_id) {
                    $fail(__('The store can no longer be changed once a campaign exists.'));
                }
            }],
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u', NotTaken::organizationName($data['store_id'] ?? null, $organization)],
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
