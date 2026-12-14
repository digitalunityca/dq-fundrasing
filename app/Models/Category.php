<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasProductImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

#[Fillable(['name_fr', 'name_en', 'description_fr', 'description_en', 'position', 'is_active'])]
class Category extends Model implements HasMedia
{
    use HasFactory, HasLocalizedAttributes, HasProductImages, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Categories a new campaign can offer. */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true);
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(Size::class)->orderBy('position');
    }

    /** Optional flavour list (used by Blizzard Cakes). */
    public function flavours(): BelongsToMany
    {
        return $this->belongsToMany(Flavour::class);
    }

    /** Which taxes the category carries, and from when. */
    public function taxRules(): HasMany
    {
        return $this->hasMany(CategoryTax::class)->orderBy('starts_on')->orderBy('id');
    }

    /** In catalogue order. */
    public function designs(): HasMany
    {
        return $this->hasMany(Design::class)->orderBy('position')->orderBy('id');
    }
}
