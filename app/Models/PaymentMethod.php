<?php

namespace App\Models;

use App\Enums\PaymentGateway;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A way to pay online (Stripe first). Stores link to it with their own credentials. */
#[Fillable(['gateway', 'name', 'position', 'is_active'])]
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Active methods in display order. */
    public function scopeOffered(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class)
            ->using(StorePaymentMethod::class)
            ->withPivot(['id', 'is_enabled', 'credentials'])
            ->withTimestamps();
    }
}
