<?php

namespace App\Models;

use App\Enums\Permission;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['name', 'contact_name', 'contact_email', 'contact_phone', 'default_earned_percentage'])]
class Organization extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    protected function casts(): array
    {
        return [
            'default_earned_percentage' => 'decimal:2',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    protected function contactName(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    protected function contactEmail(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::email($value));
    }

    protected function contactPhone(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::phone($value));
    }

    /** One logo per organization; uploading a new one replaces it. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->useDisk(config('media-library.disk_name'))
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /** Logos keep their proportions, so the thumbnail fits inside the square instead of cropping. */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('logo')
            ->fit(Fit::Contain, 200, 200)
            ->format('webp')
            ->nonQueued();
    }

    /**
     * Who sees an organization in the admin: anyone who manages organizations
     * sees them all (a new one has no campaign yet); others see those with
     * a campaign in one of their stores.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin() || $user->can(Permission::ManageOrganizations->value)) {
            return;
        }

        $query->whereHas('campaigns', fn (Builder $campaigns) => $campaigns->withTrashed()->whereIn('store_id', $user->stores->modelKeys()));
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    /** The campaign request this organization was created from, if any. */
    public function sourceLead(): HasOne
    {
        return $this->hasOne(Lead::class)->withTrashed();
    }
}
