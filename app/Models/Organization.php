<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['store_id', 'name', 'contact_name', 'contact_email', 'contact_phone', 'default_earned_percentage'])]
class Organization extends Model implements HasMedia
{
    use BelongsToStore, HasFactory, InteractsWithMedia, SoftDeletes;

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

    /** Once a campaign exists (even a deleted one), the organization stays in its store: orders and payouts follow it. */
    public function isStoreLocked(): bool
    {
        return $this->exists && $this->campaigns()->withTrashed()->exists();
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
