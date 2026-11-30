<?php

namespace App\Rules;

use App\Models\Store;
use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * No two stores share a name. The check ignores case, accents ("DQ
 * Saint-Jérôme" = "dq saint-jerome", through the column's
 * utf8mb4_unicode_ci collation), extra spaces and apostrophe style. An
 * archived store with that name blocks too, so it gets restored rather
 * than duplicated.
 */
class UniqueStoreName implements ValidationRule
{
    public function __construct(private readonly ?Store $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existing = Store::withTrashed()
            ->where('name', Text::name((string) $value))
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->first();

        if ($existing === null) {
            return;
        }

        $fail($existing->trashed()
            ? __('An archived store already has this name. Restore it instead.')
            : __('Another store already has this name.'));
    }
}
