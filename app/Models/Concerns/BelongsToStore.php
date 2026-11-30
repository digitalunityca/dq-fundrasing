<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For models owned by one store: a Manager or Store staff member only
 * ever sees the rows of their own stores; a Super Admin sees them all.
 */
trait BelongsToStore
{
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $query->whereIn($this->qualifyColumn('store_id'), $user->stores->modelKeys());
    }
}
