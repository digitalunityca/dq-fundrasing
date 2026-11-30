<?php

namespace App\Models;

use App\Enums\Province;
use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A DQ store. Its Stripe keys live encrypted in `payment_credentials`
 * as {secret_key, webhook_secret}; only a Super Admin ever sets them.
 */
#[Fillable([
    'name', 'address', 'city', 'province', 'postal_code', 'map_url', 'contact_email', 'phone',
    'opening_hours_fr', 'opening_hours_en', 'pickup_instructions_fr', 'pickup_instructions_en',
    'payment_connector', 'payment_credentials',
])]
#[Hidden(['payment_credentials'])]
class Store extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected function casts(): array
    {
        return [
            'province' => Province::class,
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

    /** "600 Bd des Laurentides, Saint-Jérôme, QC J7Z 4M5" */
    protected function fullAddress(): Attribute
    {
        return Attribute::get(fn (): string => collect([
            $this->address,
            $this->city,
            trim(($this->province?->value ?? '').' '.($this->postal_code ?? '')),
        ])->filter()->implode(', '));
    }

    protected function postalCode(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::postalCode($value));
    }

    protected function contactEmail(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::email($value));
    }

    public function hasStripeCredentials(): bool
    {
        return filled($this->payment_credentials['secret_key'] ?? null)
            && filled($this->payment_credentials['webhook_secret'] ?? null);
    }

    /** The last four characters of a saved credential, to recognize it without showing it. */
    public function credentialHint(string $key): ?string
    {
        $value = $this->payment_credentials[$key] ?? null;

        return filled($value) ? '…'.substr($value, -4) : null;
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
}
