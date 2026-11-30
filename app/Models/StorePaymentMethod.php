<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** A store's use of a payment method, with its encrypted credentials. */
#[Hidden(['credentials'])]
class StorePaymentMethod extends Pivot
{
    protected $table = 'payment_method_store';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'credentials' => 'encrypted:array',
        ];
    }

    /** Every credential the gateway requires is filled in. */
    public function hasCompleteCredentials(PaymentMethod $method): bool
    {
        foreach ($method->gateway->requiredCredentials() as $key) {
            if (blank($this->credentials[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }
}
