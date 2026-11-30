<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * The catalogue is global: whoever may manage it (the Super Admin) manages
 * every category, design and flavour. Records are only ever soft-deleted.
 */
abstract class CataloguePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->managesCatalogue($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->managesCatalogue($user);
    }

    public function create(User $user): bool
    {
        return $this->managesCatalogue($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->managesCatalogue($user);
    }

    public function delete(User $user, Model $record): bool|Response
    {
        return $this->managesCatalogue($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->managesCatalogue($user);
    }

    public function restore(User $user, Model $record): bool|Response
    {
        return $this->managesCatalogue($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->managesCatalogue($user);
    }

    public function reorder(User $user): bool
    {
        return $this->managesCatalogue($user);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    protected function managesCatalogue(User $user): bool
    {
        return $user->can(Permission::ManageCatalogue->value);
    }
}
