<?php

namespace App\Rules;

use App\Models\School;
use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A store can't have two schools with the same name. The check ignores
 * case, accents ("École Laurier" = "ecole laurier", through the column's
 * utf8mb4_unicode_ci collation), extra spaces and apostrophe style. An
 * archived school with that name blocks too, so it gets restored rather
 * than duplicated. Other stores may use the same name.
 */
class UniqueSchoolName implements ValidationRule
{
    public function __construct(
        private readonly int|string|null $storeId,
        private readonly ?School $ignore = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($this->storeId)) {
            return;
        }

        $existing = School::withTrashed()
            ->where('store_id', $this->storeId)
            ->where('name', Text::name((string) $value))
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->first();

        if ($existing === null) {
            return;
        }

        $fail($existing->trashed()
            ? __('An archived school in this store already has this name. Restore it instead.')
            : __('This store already has a school with this name.'));
    }
}
