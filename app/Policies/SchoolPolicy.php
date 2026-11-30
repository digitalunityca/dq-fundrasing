<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageSchools->value);
    }

    public function view(User $user, School $school): bool
    {
        return $this->managesSchoolsOf($user, $school);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageSchools->value);
    }

    public function update(User $user, School $school): bool
    {
        return $this->managesSchoolsOf($user, $school);
    }

    public function delete(User $user, School $school): bool
    {
        return $this->managesSchoolsOf($user, $school);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageSchools->value);
    }

    public function restore(User $user, School $school): bool
    {
        return $this->managesSchoolsOf($user, $school);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageSchools->value);
    }

    /** Schools are only ever soft-deleted. */
    public function forceDelete(User $user, School $school): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function managesSchoolsOf(User $user, School $school): bool
    {
        return $user->can(Permission::ManageSchools->value) && $user->canAccessStore($school->store_id);
    }
}
