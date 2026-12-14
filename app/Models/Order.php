<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Support\Storefront;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'number', 'campaign_id', 'participant_id', 'customer_id',
    'billing_address', 'billing_unit', 'billing_city', 'billing_province', 'billing_postal_code',
    'pickup_date', 'subtotal_cents', 'tax_cents', 'total_cents', 'locale', 'status',
    'paid_at', 'picked_up_at', 'refunded_at', 'cancelled_at',
])]
class Order extends Model
{
    use HasFactory, SoftDeletes;

    /** Paid or picked-up orders: the ones that count towards sales, the organization's share and production. */
    public function scopeCounted(Builder $query): void
    {
        $query->whereIn($this->qualifyColumn('status'), OrderStatus::counted());
    }

    /** Orders of the campaigns of the user's stores; a Super Admin sees them all. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $query->whereHas('campaign', fn (Builder $campaign) => $campaign->visibleTo($user));
    }

    /** Only paid orders (picked up or not) can be marked refunded. */
    public function isRefundable(): bool
    {
        return in_array($this->status, OrderStatus::counted(), true);
    }

    /** The order number shown to staff, or its id while numbers aren't assigned yet. */
    public function reference(): string
    {
        return $this->number ?? '#'.$this->id;
    }

    /** The buyer's own link to their order page: signed, since order ids are guessable. */
    public function confirmationUrl(): string
    {
        return Storefront::signedRoute('confirmation', ['campaignSlug' => $this->campaign->slug, 'order' => $this->id], $this->locale);
    }

    /**
     * The billing address on two lines ("1600 boul. Le Corbusier, app. 4",
     * "Laval QC H7S 1Y9"), or none for orders placed before it was asked.
     *
     * @return list<string>
     */
    public function billingAddressLines(): array
    {
        if (blank($this->billing_address)) {
            return [];
        }

        return array_values(array_filter([
            collect([$this->billing_address, $this->billing_unit])->filter()->implode(', '),
            collect([$this->billing_city, trim($this->billing_province.' '.$this->billing_postal_code)])->filter()->implode(' '),
        ]));
    }

    /** Orders of the customer with this exact email. */
    public function scopeWhereCustomerEmail(Builder $query, string $email): void
    {
        $query->whereHas('customer', fn (Builder $customer) => $customer->whereEmail($email));
    }

    protected function casts(): array
    {
        return [
            'billing_address' => 'encrypted',
            'billing_unit' => 'encrypted',
            'billing_city' => 'encrypted',
            'billing_province' => 'encrypted',
            'billing_postal_code' => 'encrypted',
            'pickup_date' => 'date',
            'subtotal_cents' => 'integer',
            'tax_cents' => 'integer',
            'total_cents' => 'integer',
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'refunded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** Who bought it; kept even if the customer is ever soft-deleted. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** Null means the buyer gave to the organization in general. */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** The taxes charged, as they were when the order was placed. */
    public function taxes(): HasMany
    {
        return $this->hasMany(OrderTax::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Everything that happened to the order's payments, oldest first. */
    public function paymentEvents(): HasManyThrough
    {
        return $this->hasManyThrough(PaymentEvent::class, Payment::class);
    }
}
