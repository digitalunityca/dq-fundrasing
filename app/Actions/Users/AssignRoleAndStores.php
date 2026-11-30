<?php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Gives a user their single role and the stores that role allows:
 * a Manager runs one or more stores, Store staff work at exactly one,
 * and a Super Admin is not tied to any store.
 */
class AssignRoleAndStores
{
    use AsAction;

    /** @param  list<int|string>  $storeIds */
    public function handle(User $user, Role $role, array $storeIds = []): User
    {
        $storeIds = $role === Role::SuperAdmin ? [] : array_values(array_unique(array_map('intval', $storeIds)));

        Validator::make(['stores' => $storeIds], [
            'stores' => match ($role) {
                Role::SuperAdmin => ['array'],
                Role::Manager => ['array', 'min:1'],
                Role::StoreStaff => ['array', 'size:1'],
            },
            'stores.*' => ['integer', 'exists:stores,id'],
        ], [
            'stores.min' => __('A manager needs at least one store.'),
            'stores.size' => __('Store staff work at exactly one store.'),
        ])->validate();

        $user->syncRoles([$role->value]);
        $user->stores()->sync($storeIds);

        return $user->unsetRelation('stores')->unsetRelation('roles');
    }
}
