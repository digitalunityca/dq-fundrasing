<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class CategoryPolicy extends CataloguePolicy
{
    /** A category with designs still in the catalogue can't be archived: archive its designs first. */
    public function delete(User $user, Model $record): bool|Response
    {
        /** @var Category $record */
        if (! $this->managesCatalogue($user)) {
            return false;
        }

        return $record->designs()->exists()
            ? Response::deny(__('Archive the designs of this category first.'))
            : true;
    }
}
