<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['store_id', 'name', 'contact_name', 'contact_email', 'contact_phone', 'default_earned_percentage'])]
class School extends Model
{
    use BelongsToStore, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'default_earned_percentage' => 'decimal:2',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    protected function contactName(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    protected function contactEmail(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::email($value));
    }

    protected function contactPhone(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Text::name($value));
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
