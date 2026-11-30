<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasProductImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

#[Fillable(['name_fr', 'name_en'])]
class Flavour extends Model implements HasMedia
{
    use HasFactory, HasLocalizedAttributes, HasProductImages, SoftDeletes;

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }
}
