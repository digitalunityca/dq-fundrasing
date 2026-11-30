<?php

namespace App\Rules;

use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Catalogue names are unique per language: two categories, two flavours,
 * or two designs of one category can't share a French (or an English)
 * name. The check ignores case, accents ("Gâteau Blizzard" = "gateau
 * blizzard", through the column's utf8mb4_unicode_ci collation), extra
 * spaces and apostrophe style. An archived record with that name blocks
 * too, so it gets restored rather than duplicated.
 */
class UniqueCatalogueName implements ValidationRule
{
    /** @param  Closure(): Builder<Model>  $query */
    private function __construct(
        private readonly Closure $query,
        private readonly string $column,
        private readonly ?Model $ignore,
        private readonly string $takenMessage,
        private readonly string $archivedMessage,
    ) {}

    public static function category(string $column, ?Category $ignore = null): self
    {
        return new self(
            fn (): Builder => Category::withTrashed(),
            $column,
            $ignore,
            __('Another category already has this name.'),
            __('An archived category already has this name. Restore it instead.'),
        );
    }

    public static function design(string $column, int|string|null $categoryId, ?Design $ignore = null): self
    {
        return new self(
            fn (): Builder => Design::withTrashed()->where('category_id', $categoryId),
            $column,
            $ignore,
            __('This category already has a design with this name.'),
            __('An archived design of this category already has this name. Restore it instead.'),
        );
    }

    public static function flavour(string $column, ?Flavour $ignore = null): self
    {
        return new self(
            fn (): Builder => Flavour::withTrashed(),
            $column,
            $ignore,
            __('Another flavour already has this name.'),
            __('An archived flavour already has this name. Restore it instead.'),
        );
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $existing = ($this->query)()
            ->where($this->column, Text::name((string) $value))
            ->when($this->ignore?->exists, fn (Builder $query) => $query->whereKeyNot($this->ignore->getKey()))
            ->first();

        if ($existing === null) {
            return;
        }

        $fail($existing->trashed() ? $this->archivedMessage : $this->takenMessage);
    }
}
