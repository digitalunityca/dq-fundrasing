<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A category carries a tax from a day (and, optionally, until a day, both included). */
#[Fillable(['category_id', 'tax_id', 'starts_on', 'ends_on'])]
class CategoryTax extends Model
{
    protected $table = 'category_tax';

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /** The rules that apply to sales made on this day. */
    public function scopeInEffectOn(Builder $query, CarbonInterface $day): void
    {
        $date = $day->toDateString();

        $query->where($this->qualifyColumn('starts_on'), '<=', $date)
            ->where(fn (Builder $query) => $query->whereNull($this->qualifyColumn('ends_on'))->orWhere($this->qualifyColumn('ends_on'), '>=', $date));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }
}
