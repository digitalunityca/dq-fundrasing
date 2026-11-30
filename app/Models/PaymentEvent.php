<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that happened to a payment: created at the provider, checked
 * on the buyer's return, reported by a webhook, or marked refunded by staff.
 */
#[Fillable(['payment_id', 'source', 'type', 'provider_status', 'amount_cents', 'is_live', 'user_id', 'occurred_at'])]
class PaymentEvent extends Model
{
    public const string SOURCE_CREATE = 'create';

    public const string SOURCE_RETURN = 'return';

    public const string SOURCE_WEBHOOK = 'webhook';

    public const string SOURCE_ADMIN = 'admin';

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'is_live' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "Paiement créé", "Webhook · payment_intent.succeeded", "Marquée remboursée"… */
    public function label(): string
    {
        return match ($this->source) {
            self::SOURCE_CREATE => __('Payment created'),
            self::SOURCE_RETURN => __('Checked on the buyer\'s return'),
            self::SOURCE_WEBHOOK => __('Stripe webhook'),
            self::SOURCE_ADMIN => __('Marked refunded'),
            default => $this->source,
        };
    }
}
