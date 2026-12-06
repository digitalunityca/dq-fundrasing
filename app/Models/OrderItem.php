<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['order_id', 'design_id', 'size_id', 'flavour_id', 'quantity', 'unit_price_cents'])]
class OrderItem extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
        ];
    }

    public function lineTotalCents(): int
    {
        return $this->quantity * $this->unit_price_cents;
    }

    /** "Blizzard Oreo — 8 po rond, Vanille", as on the receipt. */
    public function description(?string $locale = null): string
    {
        $details = collect([$this->size?->localized('name', $locale), $this->flavour?->localized('name', $locale)])->filter()->implode(', ');

        return $this->design?->localized('name', $locale).($details === '' ? '' : ' — '.$details);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Archived designs, sizes and flavours still name the lines of past orders. */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class)->withTrashed();
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class)->withTrashed();
    }

    public function flavour(): BelongsTo
    {
        return $this->belongsTo(Flavour::class)->withTrashed();
    }
}
