<?php

namespace App\Models;

use App\Enums\Province;
use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * A DQ store. The payment methods it accepts, with their encrypted
 * credentials, hang off the payment_method_store pivot; only a Super
 * Admin ever sets them.
 */
#[Fillable([
    'name', 'address', 'city', 'province', 'postal_code', 'map_url', 'contact_email', 'phone',
    'opening_hours_fr', 'opening_hours_en', 'pickup_instructions_fr', 'pickup_instructions_en',
])]
class Store extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected function casts(): array
    {
        return [
            'province' => Province::class,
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

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::phone($value));
    }

    protected function contactEmail(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::email($value));
    }

    /** The store link to a payment method, or null when the store never set it up. */
    public function paymentLink(PaymentMethod $method): ?StorePaymentMethod
    {
        /** @var PaymentMethod|null $linked */
        $linked = $this->paymentMethods->firstWhere('id', $method->id);

        return $linked?->pivot;
    }

    /** Payment methods turned on for this store with every credential filled in. */
    public function readyPaymentMethods(): Collection
    {
        return $this->paymentMethods
            ->filter(fn (PaymentMethod $method): bool => $method->is_active
                && $method->pivot->is_enabled
                && $method->pivot->hasCompleteCredentials($method))
            ->values();
    }

    public function acceptsOnlinePayment(): bool
    {
        return $this->readyPaymentMethods()->isNotEmpty();
    }

    /** "https://www.google.com/maps/search/?api=1&query=DQ Laval, 1600 boul. …" */
    public function mapSearchUrl(): string
    {
        return self::mapSearchUrlFor($this->name, $this->address, $this->city, $this->province?->value, $this->postal_code);
    }

    /** The same link built from raw form values, so the form can show it while typing. */
    public static function mapSearchUrlFor(?string $name, ?string $address, ?string $city, ?string $province, ?string $postalCode): ?string
    {
        if (blank($address) || blank($city)) {
            return null;
        }

        $query = collect([$name, $address, $city, trim($province.' '.Text::postalCode($postalCode))])
            ->map(fn (?string $part): ?string => Text::name($part))
            ->filter()
            ->implode(', ');

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }

    public function paymentMethods(): BelongsToMany
    {
        return $this->belongsToMany(PaymentMethod::class)
            ->using(StorePaymentMethod::class)
            ->withPivot(['id', 'is_enabled', 'credentials'])
            ->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
