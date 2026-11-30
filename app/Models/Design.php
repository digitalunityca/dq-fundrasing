<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasProductImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/** A design is the product a buyer picks; sizes and flavours come from its category. */
#[Fillable(['category_id', 'name_fr', 'name_en', 'description_fr', 'description_en', 'is_active', 'position'])]
class Design extends Model implements HasMedia
{
    use HasFactory, HasLocalizedAttributes, HasProductImages, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /** Designs a new campaign can offer: active, in an active category. */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true)
            ->whereHas('category', fn (Builder $category) => $category->active());
    }

    /** Whether a new campaign can offer this design. */
    public function isOffered(): bool
    {
        return $this->is_active && (bool) $this->category?->is_active;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
