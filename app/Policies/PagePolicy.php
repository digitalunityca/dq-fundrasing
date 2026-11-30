<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Page;
use App\Models\User;

/** Storefront pages are global; only whoever may manage pages (the Super Admin) edits them. */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManagePages->value);
    }

    public function forceDelete(User $user, Page $page): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ManagePages->value);
    }
}
