<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasProductImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/** A design is the product a buyer picks; sizes and flavours come from its category. */
#[Fillable(['category_id', 'name_fr', 'name_en', 'description_fr', 'description_en'])]
class Design extends Model implements HasMedia
{
    use HasFactory, HasLocalizedAttributes, HasProductImages, SoftDeletes;

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
