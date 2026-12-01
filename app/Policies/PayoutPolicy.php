<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payout;
use App\Models\User;

/** "Manage organization payouts", only within the user's own stores. */
class PayoutPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManagePayouts->value);
    }

    public function view(User $user, Payout $payout): bool
    {
        return $this->managesPayoutsOf($user, $payout);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManagePayouts->value);
    }

    public function update(User $user, Payout $payout): bool
    {
        return $this->managesPayoutsOf($user, $payout);
    }

    public function delete(User $user, Payout $payout): bool
    {
        return $this->managesPayoutsOf($user, $payout);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManagePayouts->value);
    }

    public function restore(User $user, Payout $payout): bool
    {
        return $this->managesPayoutsOf($user, $payout);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManagePayouts->value);
    }

    /** Payouts are only ever soft-deleted, to keep the history. */
    public function forceDelete(User $user, Payout $payout): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function managesPayoutsOf(User $user, Payout $payout): bool
    {
        return $user->can(Permission::ManagePayouts->value) && $user->canAccessStore($payout->store_id);
    }
}
