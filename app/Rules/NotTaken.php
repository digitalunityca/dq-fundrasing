<?php

namespace App\Rules;

use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A name or email no other record already uses. Names ignore case, accents
 * ("École Laurier" = "ecole laurier", through the columns'
 * utf8mb4_unicode_ci collation), extra spaces and apostrophe style; emails
 * ignore case and surrounding spaces. An archived record with the value
 * blocks too, with a message pointing to restoring it rather than creating
 * a duplicate. Organizations are unique per store and designs per category.
 */
class NotTaken implements ValidationRule
{
    /**
     * @param  Closure(): Builder<Model>  $query
     * @param  Closure(string): ?string  $normalize
     */
    private function __construct(
        private readonly Closure $query,
        private readonly string $column,
        private readonly Closure $normalize,
        private readonly ?Model $ignore,
        private readonly string $takenMessage,
        private readonly string $archivedMessage,
    ) {}

    public static function storeName(?Store $ignore = null): self
    {
        return new self(
            fn (): Builder => Store::withTrashed(),
            'name',
            Text::name(...),
            $ignore,
            __('Another store already has this name.'),
            __('An archived store already has this name. Restore it instead.'),
        );
    }

    public static function organizationName(int|string|null $storeId, ?Organization $ignore = null): self
    {
        return new self(
            fn (): Builder => Organization::withTrashed()->where('store_id', $storeId),
            'name',
            Text::name(...),
            $ignore,
            __('This store already has an organization with this name.'),
            __('An archived organization in this store already has this name. Restore it instead.'),
        );
    }

    public static function userEmail(?User $ignore = null): self
    {
        return new self(
            fn (): Builder => User::withTrashed(),
            'email',
            Text::email(...),
            $ignore,
            __('Another user already has this email.'),
            __('An archived user already has this email. Restore that user instead.'),
        );
    }

    public static function categoryName(string $column, ?Category $ignore = null): self
    {
        return new self(
            fn (): Builder => Category::withTrashed(),
            $column,
            Text::name(...),
            $ignore,
            __('Another category already has this name.'),
            __('An archived category already has this name. Restore it instead.'),
        );
    }

    public static function designName(string $column, int|string|null $categoryId, ?Design $ignore = null): self
    {
        return new self(
            fn (): Builder => Design::withTrashed()->where('category_id', $categoryId),
            $column,
            Text::name(...),
            $ignore,
            __('This category already has a design with this name.'),
            __('An archived design of this category already has this name. Restore it instead.'),
        );
    }

    public static function flavourName(string $column, ?Flavour $ignore = null): self
    {
        return new self(
            fn (): Builder => Flavour::withTrashed(),
            $column,
            Text::name(...),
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
            ->where($this->column, ($this->normalize)((string) $value))
            ->when($this->ignore?->exists, fn (Builder $query) => $query->whereKeyNot($this->ignore->getKey()))
            ->first();

        if ($existing === null) {
            return;
        }

        $fail($existing->trashed() ? $this->archivedMessage : $this->takenMessage);
    }
}
