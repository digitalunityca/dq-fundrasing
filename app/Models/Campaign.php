<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'store_id', 'school_id', 'name', 'slug', 'message_fr', 'message_en',
    'sale_starts_on', 'sale_ends_on', 'pickup_starts_on', 'pickup_ends_on',
    'earned_percentage', 'status',
    'payout_amount_cents', 'payout_date', 'payout_method', 'payout_note',
])]
/**
 * A school's fundraising campaign, sold on its own subdomain
 * ({slug}.{root_domain}). It belongs to the school's store.
 */
class Campaign extends Model
{
    use BelongsToStore, HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected function casts(): array
    {
        return [
            'sale_starts_on' => 'date',
            'sale_ends_on' => 'date',
            'pickup_starts_on' => 'date',
            'pickup_ends_on' => 'date',
            'payout_date' => 'date',
            'earned_percentage' => 'decimal:2',
            'payout_amount_cents' => 'integer',
            'status' => CampaignStatus::class,
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function designs(): HasMany
    {
        return $this->hasMany(CampaignDesign::class)->orderBy('position');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function qrScans(): HasMany
    {
        return $this->hasMany(QrScan::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * The status shown to people: a published campaign is Scheduled before
     * its sale period, Open during it and Closed after it, until the school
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
     * The subdomain can't change once the campaign is published or has
     * student codes: the QR cards already printed point to it.
     */
    public function isSlugLocked(): bool
    {
        return $this->exists && (! $this->isDraft() || $this->students()->withTrashed()->exists());
    }

    /** "laurier.dq-fundraising.localhost:8090" */
    public function host(): string
    {
        $port = parse_url((string) config('app.url'), PHP_URL_PORT);

        return $this->slug.'.'.config('platform.root_domain').($port ? ":{$port}" : '');
    }

    /** The storefront URL of the campaign, e.g. https://laurier.example.ca/r/K7M2QP */
    public function url(string $path = ''): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$this->host()}".($path === '' ? '' : '/'.ltrim($path, '/'));
    }
}
