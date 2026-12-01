<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\Storefront;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'store_id', 'organization_id', 'name', 'slug', 'message_fr', 'message_en',
    'sale_starts_on', 'sale_ends_on', 'pickup_starts_on', 'pickup_ends_on',
    'earned_percentage', 'status',
])]
/**
 * An organization's fundraising campaign, sold at /campagne/{slug} (French)
 * and /en/campaign/{slug} (English) on the main site. It belongs to the
 * organization's store.
 */
class Campaign extends Model implements HasMedia
{
    /** Short enough to read and type in a link. */
    public const int SLUG_MAX_LENGTH = 63;

    use BelongsToStore, HasFactory, HasLocalizedAttributes, InteractsWithMedia, SoftDeletes;

    protected function casts(): array
    {
        return [
            'sale_starts_on' => 'date',
            'sale_ends_on' => 'date',
            'pickup_starts_on' => 'date',
            'pickup_ends_on' => 'date',
            'earned_percentage' => 'decimal:2',
            'status' => CampaignStatus::class,
        ];
    }

    /** One optional logo per campaign; uploading a new one replaces it. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->useDisk(config('media-library.disk_name'))
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /** Logos keep their proportions, so the thumbnail fits inside the square instead of cropping. */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('logo')
            ->fit(Fit::Contain, 200, 200)
            ->format('webp')
            ->nonQueued();
    }

    /** The campaign's own logo, else its organization's; null when neither has one. */
    public function logoUrl(): ?string
    {
        $url = $this->getFirstMediaUrl('logo', 'thumb') ?: $this->organization?->getFirstMediaUrl('logo', 'thumb');

        return $url ?: null;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function designs(): HasMany
    {
        return $this->hasMany(CampaignDesign::class)->orderBy('position');
    }

    /** In alphabetical order, as buyers see them. */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->orderBy('name');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /**
     * Adds sales_subtotal_cents (paid and picked-up orders, before tax),
     * counted_orders_count and paid_out_cents, so earnedCents() and
     * balanceCents() need no extra query.
     */
    public function scopeWithEarnings(Builder $query): void
    {
        $query
            ->withCount(['orders as counted_orders_count' => fn (Builder $query) => $query->counted()])
            ->withSum(['orders as sales_subtotal_cents' => fn (Builder $query) => $query->counted()], 'subtotal_cents')
            ->withSum('payouts as paid_out_cents', 'amount_cents');
    }

    /** Paid and picked-up order subtotals, before tax. Refunded and cancelled orders don't count. */
    public function salesSubtotalCents(): int
    {
        return (int) ($this->sales_subtotal_cents ?? $this->orders()->counted()->sum('subtotal_cents'));
    }

    /** The organization's share: sales before tax × the campaign's percentage, rounded to the cent. */
    public function earnedCents(): int
    {
        return self::shareOf($this->salesSubtotalCents(), $this->earned_percentage);
    }

    public function paidOutCents(): int
    {
        return (int) ($this->paid_out_cents ?? $this->payouts()->sum('amount_cents'));
    }

    /** What the store still owes the organization (negative when it paid too much). */
    public function balanceCents(): int
    {
        return $this->earnedCents() - $this->paidOutCents();
    }

    public static function shareOf(int $subtotalCents, string|float|int|null $percentage): int
    {
        return (int) round($subtotalCents * (float) $percentage / 100);
    }

    /**
     * Once sales are over and the payouts cover what the organization earned, the
     * campaign is completed; when a payout is changed or archived and they
     * no longer do, it goes back to its dated status.
     */
    public function syncCompletion(): void
    {
        $this->unsetRelation('payouts');
        unset($this->paid_out_cents, $this->sales_subtotal_cents);

        $isPaidOut = $this->earnedCents() > 0 && $this->balanceCents() <= 0;

        if ($this->status === CampaignStatus::Scheduled && $isPaidOut && $this->sale_ends_on->lt(today())) {
            $this->update(['status' => CampaignStatus::Completed]);
        } elseif ($this->status === CampaignStatus::Completed && ! $isPaidOut) {
            $this->update(['status' => CampaignStatus::Scheduled]);
        }
    }

    /**
     * The status shown to people: a published campaign is Scheduled before
     * its sale period, Open during it and Closed after it, until the organization
     * is paid out (Completed).
     */
    public function currentStatus(): CampaignStatus
    {
        if ($this->status !== CampaignStatus::Scheduled) {
            return $this->status;
        }

        $today = today();

        return match (true) {
            $today->lt($this->sale_starts_on) => CampaignStatus::Scheduled,
            $today->lte($this->sale_ends_on) => CampaignStatus::Open,
            default => CampaignStatus::Closed,
        };
    }

    /** Filters on currentStatus() in SQL. */
    public function scopeWhereCurrentStatus(Builder $query, CampaignStatus $status): void
    {
        $today = today()->toDateString();
        $published = fn (Builder $query) => $query->where('status', CampaignStatus::Scheduled);

        match ($status) {
            CampaignStatus::Draft, CampaignStatus::Completed => $query->where('status', $status),
            CampaignStatus::Scheduled => $query->where($published)->whereDate('sale_starts_on', '>', $today),
            CampaignStatus::Open => $query->where($published)->whereDate('sale_starts_on', '<=', $today)->whereDate('sale_ends_on', '>=', $today),
            CampaignStatus::Closed => $query->where($published)->whereDate('sale_ends_on', '<', $today),
        };
    }

    public function isDraft(): bool
    {
        return $this->status === CampaignStatus::Draft;
    }

    /**
     * The address (and organization) can't change once the campaign has been
     * published: its link is shared from then on. Going back to draft keeps
     * the lock once orders exist, since they follow the organization.
     */
    public function isSlugLocked(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->getOriginal('status') !== CampaignStatus::Draft || $this->orders()->exists();
    }

    /** The campaign page, e.g. https://dqgateaux.ca/campagne/ecole-laurier (French unless asked). */
    public function url(?string $locale = Storefront::DEFAULT_LOCALE): string
    {
        return Storefront::route('campaign', ['campaignSlug' => $this->slug], $locale);
    }

    /** The same link without the scheme, short enough to print or text: "dqgateaux.ca/campagne/ecole-laurier". */
    public function displayUrl(): string
    {
        return preg_replace('#^https?://#', '', $this->url());
    }

    /**
     * The address suggested from the organization and campaign names, e.g.
     * "ecole-laurier-printemps-2027", made unique among all campaigns
     * (archived ones included) with a -2, -3… suffix when needed.
     */
    public static function suggestSlug(?string $organizationName, ?string $campaignName, ?self $ignore = null): string
    {
        $base = Str::of(Str::slug(trim("{$organizationName} {$campaignName}")))
            ->limit(self::SLUG_MAX_LENGTH - 3, '')
            ->trim('-')
            ->toString();

        if (strlen($base) < 3) {
            return '';
        }

        $slug = $base;

        for ($suffix = 2; static::withTrashed()->where('slug', $slug)->when($ignore?->exists, fn ($query) => $query->whereKeyNot($ignore->getKey()))->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
