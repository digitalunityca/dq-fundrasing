<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money the store paid an organization for one campaign, outside the system.
 * Recording, changing or archiving one updates whether the campaign is
 * completed (see Campaign::syncCompletion()).
 */
#[Fillable(['campaign_id', 'organization_id', 'store_id', 'amount_cents', 'paid_on', 'method', 'reference', 'note', 'recorded_by'])]
class Payout extends Model
{
    use BelongsToStore, HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Payout $payout): void {
            if ($payout->isDirty('campaign_id') || ! $payout->exists) {
                $campaign = Campaign::withTrashed()->findOrFail($payout->campaign_id);
                $payout->organization_id = $campaign->organization_id;
                $payout->store_id = $campaign->store_id;
            }
        });

        $sync = function (Payout $payout): void {
            Campaign::withTrashed()->find($payout->campaign_id)?->syncCompletion();

            if ($payout->wasChanged('campaign_id') && $payout->getOriginal('campaign_id')) {
                Campaign::withTrashed()->find($payout->getOriginal('campaign_id'))?->syncCompletion();
            }
        };

        static::saved($sync);
        static::deleted($sync);
        static::restored($sync);
    }

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_on' => 'date',
            'method' => PayoutMethod::class,
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class)->withTrashed();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
