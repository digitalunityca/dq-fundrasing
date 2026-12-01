<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A person raising money in one campaign, entered by staff as written (any
 * name, no format imposed). Buyers pick one at checkout and the sale is
 * credited to them. The public only sees publicName().
 */
#[Fillable(['campaign_id', 'name'])]
class Participant extends Model
{
    use HasFactory, SoftDeletes;

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** First name and last initial: "Marie-Ève Tremblay Roy" → "Marie-Ève R." A single word stays as is. */
    public function publicName(): string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];

        if (count($words) < 2) {
            return $this->name;
        }

        return $words[0].' '.Str::upper(Str::substr(end($words), 0, 1)).'.';
    }
}
