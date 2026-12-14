<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Models\Concerns\HasTaxRate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A tax charged on an order, copied with its name and rate when the order was placed. */
#[Fillable(['order_id', 'tax_id', 'name_fr', 'name_en', 'rate', 'taxable_cents', 'amount_cents'])]
class OrderTax extends Model
{
    use HasLocalizedAttributes, HasTaxRate;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:3',
            'taxable_cents' => 'integer',
            'amount_cents' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
