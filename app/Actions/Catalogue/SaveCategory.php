<?php

namespace App\Actions\Catalogue;

use App\Actions\Catalogue\Concerns\CleansCatalogueText;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\User;
use App\Rules\DistinctName;
use App\Rules\UniqueCatalogueName;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a category with its sizes (in the given order, each
 * with its one price) and its optional flavour list. A size left out of
 * the list is archived, so past campaigns and orders keep pointing to it.
 */
class SaveCategory
{
    use AsAction;
    use CleansCatalogueText;

    /**
     * @param  array{
     *     name_fr: string, name_en: string, description_fr?: ?string, description_en?: ?string, is_active?: bool,
     *     flavour_ids?: list<int|string>,
     *     sizes: list<array{id?: ?int, name_fr: string, name_en: string, servings_fr?: ?string, servings_en?: ?string, price?: string|int|float|null, price_cents?: ?int}>,
     * }  $data
     */
    public function handle(User $actor, array $data, ?Category $category = null): Category
    {
        if (! $actor->can(Permission::ManageCatalogue->value)) {
            throw new AuthorizationException(__('You are not allowed to manage the catalogue.'));
        }

        $category ??= new Category;
        $data = $this->cleanLocalized($data);
        $data['sizes'] = array_values(array_map($this->cleanSize(...), $data['sizes'] ?? []));
        $data['flavour_ids'] = array_values(array_unique(array_map('intval', $data['flavour_ids'] ?? [])));

        Validator::make($data, [
            'name_fr' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::category('name_fr', $category)],
            'name_en' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::category('name_en', $category)],
            'description_fr' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'flavour_ids' => ['array'],
            'flavour_ids.*' => ['integer', Rule::exists('flavours', 'id')->withoutTrashed()],
            'sizes' => ['required', 'array', 'min:1', 'max:20'],
            ...$this->sizeRules($data['sizes'], $category),
        ], [
            'name_fr.regex' => __('The name must contain letters.'),
            'name_en.regex' => __('The name must contain letters.'),
            'sizes.required' => __('Add at least one size.'),
            'sizes.min' => __('Add at least one size.'),
            'sizes.*.price_cents.required' => __('Enter a price, e.g. 39,99.'),
            'sizes.*.price_cents.min' => __('The price must be at least 0,01 $.'),
            'sizes.*.price_cents.max' => __('The price can\'t exceed 9 999,99 $.'),
        ])->validate();

        return DB::transaction(function () use ($category, $data): Category {
            $category->fill(Arr::only($data, ['name_fr', 'name_en', 'description_fr', 'description_en', 'is_active']))->save();

            $keptIds = [];

            foreach ($data['sizes'] as $position => $attributes) {
                $size = filled($attributes['id'] ?? null)
                    ? $category->sizes()->findOrFail($attributes['id'])
                    : $category->sizes()->make();

                $size->fill(Arr::except($attributes, ['id']) + ['position' => $position])->save();
                $keptIds[] = $size->getKey();
            }

            $category->sizes()->whereKeyNot($keptIds)->get()->each->delete();
            $category->flavours()->sync($data['flavour_ids']);

            return $category->unsetRelation('sizes');
        });
    }

    /**
     * @param  list<array<string, mixed>>  $sizes
     * @return array<string, mixed>
     */
    private function sizeRules(array $sizes, Category $category): array
    {
        $rules = [];

        foreach ($sizes as $index => $size) {
            $others = Arr::except($sizes, [$index]);

            $rules += [
                "sizes.{$index}.id" => ['nullable', 'integer', Rule::exists('sizes', 'id')->where('category_id', $category->getKey() ?? 0)->withoutTrashed()],
                "sizes.{$index}.name_fr" => ['required', 'string', 'max:100', new DistinctName(array_column($others, 'name_fr'), __('Two sizes have the same name.'))],
                "sizes.{$index}.name_en" => ['required', 'string', 'max:100', new DistinctName(array_column($others, 'name_en'), __('Two sizes have the same name.'))],
                "sizes.{$index}.servings_fr" => ['nullable', 'string', 'max:100'],
                "sizes.{$index}.servings_en" => ['nullable', 'string', 'max:100'],
                "sizes.{$index}.price_cents" => ['required', 'integer', 'min:1', 'max:999999'],
            ];
        }

        return $rules;
    }

    /**
     * Takes the price in dollars ("39,99") or already in cents.
     *
     * @param  array<string, mixed>  $size
     * @return array<string, mixed>
     */
    private function cleanSize(array $size): array
    {
        if (array_key_exists('price', $size)) {
            $size['price_cents'] = Money::toCents($size['price']);
            unset($size['price']);
        }

        return Arr::only(
            $this->cleanLocalized($size, ['name', 'servings'], []),
            ['id', 'name_fr', 'name_en', 'servings_fr', 'servings_en', 'price_cents'],
        );
    }
}
