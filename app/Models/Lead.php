<?php

namespace App\Models;

use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A campaign request from the public site, followed up by staff until it becomes an organization or is lost. */
#[Fillable([
    'organization_name', 'contact_name', 'email', 'phone', 'city', 'group_type',
    'expected_participants', 'desired_period', 'message', 'locale', 'status', 'notes',
])]
#[Hidden(['email_hash'])]
class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Lead $lead): void {
            if ($lead->isDirty('email')) {
                $lead->email_hash = Customer::hashEmail($lead->email);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'contact_name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'group_type' => GroupType::class,
            'status' => LeadStatus::class,
            'expected_participants' => 'integer',
            'converted_at' => 'datetime',
        ];
    }

    protected function organizationName(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    public function isConverted(): bool
    {
        return $this->organization_id !== null;
    }

    /** The organization this request became, once converted. */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }
}
