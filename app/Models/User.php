<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\Role;
use App\Support\Text;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locale' => Locale::class,
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::email($value));
    }

    /** Managers link to many stores, Store staff to one. */
    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin);
    }

    /** Each user holds exactly one role. */
    public function role(): ?Role
    {
        $name = $this->roles->first()?->name;

        return $name === null ? null : Role::from($name);
    }

    /** Super Admins reach every store; everyone else only their assigned ones. */
    public function canAccessStore(Store|int $store): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $storeId = $store instanceof Store ? $store->getKey() : $store;

        return $this->stores->contains('id', $storeId);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(array_column(Role::cases(), 'value'));
    }
}
