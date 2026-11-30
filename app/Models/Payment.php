<?php

namespace App\Models;

use App\Actions\Storefront\StartPayment;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['order_id', 'connector', 'external_id', 'status', 'amount_cents', 'responses'])]
class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'responses' => 'array', // raw connector responses and webhook payloads
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    /**
     * Logs what happened to the payment, from the provider's view of it.
     *
     * @param  array<string, mixed>  $raw  the provider's payment (for Stripe, the PaymentIntent)
     */
    public function recordEvent(string $source, array $raw = [], ?User $user = null): PaymentEvent
    {
        return $this->events()->create([
            'source' => $source,
            'type' => $raw['webhook_event'] ?? null,
            'provider_status' => $raw['status'] ?? null,
            'amount_cents' => $raw['amount'] ?? null,
            'is_live' => (bool) ($raw['livemode'] ?? $this->isLive()),
            'user_id' => $user?->id,
            'payload' => $raw === [] ? null : StartPayment::withoutSecret($raw),
            'occurred_at' => now(),
        ]);
    }

    /** Whether the provider took real money (Stripe live mode) rather than a test payment. */
    public function isLive(): bool
    {
        return (bool) collect($this->responses ?? [])->contains(fn (array $response): bool => (bool) ($response['data']['livemode'] ?? false));
    }

    /** The payment in the store's Stripe dashboard (test or live). */
    public function dashboardUrl(): ?string
    {
        if ($this->connector !== 'stripe' || blank($this->external_id)) {
            return null;
        }

        return 'https://dashboard.stripe.com/'.($this->isLive() ? '' : 'test/').'payments/'.rawurlencode($this->external_id);
    }
}
