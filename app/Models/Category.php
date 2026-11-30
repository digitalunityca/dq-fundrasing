<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasProductImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

#[Fillable(['name_fr', 'name_en', 'description_fr', 'description_en', 'position'])]
class Category extends Model implements HasMedia
{
    use HasFactory, HasLocalizedAttributes, HasProductImages, SoftDeletes;

    public function sizes(): HasMany
    {
        return $this->hasMany(Size::class)->orderBy('position');
    }

    /** Optional flavour list (used by Blizzard Cakes). */
    public function flavours(): BelongsToMany
    {
        return $this->belongsToMany(Flavour::class);
    }

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }
}
