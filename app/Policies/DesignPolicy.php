<?php

namespace App\Policies;

use App\Models\Design;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class DesignPolicy extends CataloguePolicy
{
    /** A design comes back only once its category is back. */
    public function restore(User $user, Model $record): bool|Response
    {
        /** @var Design $record */
        if (! $this->managesCatalogue($user)) {
            return false;
        }

        return $record->category()->exists()
            ? true
            : Response::deny(__('Restore the category of this design first.'));
    }
}
