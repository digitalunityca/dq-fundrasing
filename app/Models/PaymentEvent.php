<?php

namespace App\Models;

use App\Support\AdminDates;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something that happened to a payment: created at the provider, checked
 * on the buyer's return, reported by a webhook, or marked refunded by staff.
 */
#[Fillable(['payment_id', 'source', 'type', 'provider_status', 'amount_cents', 'is_live', 'user_id', 'payload', 'occurred_at'])]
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
            'payload' => 'array', // what the provider returned, without the client secret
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

    /**
     * The fields staff look for, read from Stripe's PaymentIntent: status,
     * amount, card, 3D Secure outcome, decline and the related Stripe IDs.
     * Missing fields are left out.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        $intent = $this->payload ?? [];
        $charge = is_array($intent['latest_charge'] ?? null) ? $intent['latest_charge'] : [];
        $error = is_array($intent['last_payment_error'] ?? null) ? $intent['last_payment_error'] : [];
        $card = $charge['payment_method_details']['card']
            ?? (is_array($intent['payment_method'] ?? null) ? ($intent['payment_method']['card'] ?? null) : null)
            ?? ($error['payment_method']['card'] ?? null)
            ?? [];
        $id = fn (mixed $value): ?string => is_array($value) ? ($value['id'] ?? null) : $value;

        return array_filter([
            __('Stripe status') => $intent['status'] ?? $this->provider_status,
            __('Amount') => isset($intent['amount']) ? Money::format((int) $intent['amount']).' '.strtoupper((string) ($intent['currency'] ?? '')) : null,
            __('Amount received') => isset($intent['amount_received']) ? Money::format((int) $intent['amount_received']) : null,
            __('Card') => $card ? trim(ucfirst((string) ($card['brand'] ?? '')).' •••• '.($card['last4'] ?? '').(isset($card['exp_month']) ? sprintf(' · %02d/%s', $card['exp_month'], $card['exp_year'] ?? '') : '')) : null,
            __('Wallet') => $card['wallet']['type'] ?? null,
            __('3D Secure') => $card['three_d_secure']['result'] ?? null,
            __('Risk') => isset($charge['outcome']) ? trim(($charge['outcome']['risk_level'] ?? '').' · '.($charge['outcome']['seller_message'] ?? ''), ' ·') : null,
            __('Decline code') => $error['decline_code'] ?? $error['code'] ?? $charge['failure_code'] ?? null,
            __('Error message') => $error['message'] ?? $charge['failure_message'] ?? null,
            __('Cancellation reason') => $intent['cancellation_reason'] ?? null,
            __('Webhook event') => $intent['webhook_event'] ?? null,
            __('Webhook event ID') => $intent['webhook_event_id'] ?? null,
            __('PaymentIntent') => $intent['id'] ?? $this->payment?->external_id,
            __('Charge') => $id($intent['latest_charge'] ?? null),
            __('Payment method') => $id($intent['payment_method'] ?? null),
            __('Created at Stripe') => isset($intent['created']) ? Carbon::createFromTimestamp($intent['created'], config('app.timezone'))->format(AdminDates::DATE_TIME) : null,
        ], fn (?string $value): bool => filled($value));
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
