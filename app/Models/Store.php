<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'address', 'contact_email', 'phone', 'opening_hours', 'payment_connector', 'payment_credentials'])]
#[Hidden(['payment_credentials'])]
class Store extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'payment_credentials' => 'encrypted:array',
        ];
    }

    /** Super Admins see every store; everyone else only their assigned ones. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $query->whereKey($user->stores->modelKeys());
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(StorePrice::class);
    }
}
