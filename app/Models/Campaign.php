<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
class Campaign extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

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

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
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
}
