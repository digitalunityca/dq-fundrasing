<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasTaxRate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A sales tax such as TPS (5 %) or TVQ (9,975 %). Categories say which
 * taxes they carry and from when; orders keep their own copy of the rate.
 */
#[Fillable(['name_fr', 'name_en', 'rate', 'position'])]
class Tax extends Model
{
    use HasFactory, HasLocalizedAttributes, HasTaxRate, SoftDeletes;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:3',
        ];
    }

    public function categoryRules(): HasMany
    {
        return $this->hasMany(CategoryTax::class);
    }
}
