<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;

/** Campaign requests aren't tied to a store: whoever manages leads sees and follows them all. */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    /** Leads only come from the public form. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    /** Turning a lead into an organization also needs the right to create organizations. */
    public function convert(User $user, Lead $lead): bool
    {
        return ! $lead->isConverted()
            && $user->can(Permission::ManageLeads->value)
            && $user->can('create', Organization::class);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    public function restore(User $user, Lead $lead): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageLeads->value);
    }

    /** Leads are only ever soft-deleted. */
    public function forceDelete(User $user, Lead $lead): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
