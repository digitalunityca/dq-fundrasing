<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageOrganizations->value);
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->managesOrganizationsOf($user, $organization);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageOrganizations->value);
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->managesOrganizationsOf($user, $organization);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $this->managesOrganizationsOf($user, $organization);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageOrganizations->value);
    }

    public function restore(User $user, Organization $organization): bool
    {
        return $this->managesOrganizationsOf($user, $organization);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageOrganizations->value);
    }

    /** Organizations are only ever soft-deleted. */
    public function forceDelete(User $user, Organization $organization): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /** Organizations aren't tied to a store, so whoever manages organizations manages them all. */
    private function managesOrganizationsOf(User $user, Organization $organization): bool
    {
        return $user->can(Permission::ManageOrganizations->value);
    }
}
