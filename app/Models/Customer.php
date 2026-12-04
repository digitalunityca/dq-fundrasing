<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Someone who bought on the storefront: one per email, found by the email's
 * keyed hash since the email itself is encrypted. Guest checkout, so no
 * login; each checkout updates the name and phone to the latest given.
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone'])]
#[Hidden(['email_hash'])]
class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            if ($customer->isDirty('email')) {
                $customer->email_hash = static::hashEmail($customer->email);
            }
        });
    }

    /** Normalized, keyed hash so an exact email finds its row on encrypted data. */
    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), config('app.key'));
    }

    public function scopeWhereEmail(Builder $query, string $email): void
    {
        $query->where($this->qualifyColumn('email_hash'), static::hashEmail($email));
    }

    /** Customers with at least one order the user can see; a Super Admin sees them all. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $query->whereHas('orders', fn (Builder $orders) => $orders->visibleTo($user));
    }

    public function name(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    protected function casts(): array
    {
        return [
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
