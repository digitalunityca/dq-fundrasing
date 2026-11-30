<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Codes are only generated (GenerateStudentCodes), never typed or edited.
 * An unused code can be archived, e.g. after generating too many.
 */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageStudents->value);
    }

    public function view(User $user, Student $student): bool
    {
        return $this->managesCodesOf($user, $student);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Student $student): bool
    {
        return false;
    }

    public function delete(User $user, Student $student): bool|Response
    {
        if (! $this->managesCodesOf($user, $student)) {
            return false;
        }

        return $student->qrScans()->exists() || $student->orders()->exists()
            ? Response::deny(__('This code was already scanned or used in an order.'))
            : true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageStudents->value);
    }

    public function restore(User $user, Student $student): bool
    {
        return $this->managesCodesOf($user, $student);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageStudents->value);
    }

    public function forceDelete(User $user, Student $student): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function managesCodesOf(User $user, Student $student): bool
    {
        return $user->can(Permission::ManageStudents->value) && $user->canAccessStore($student->campaign->store_id);
    }
}
