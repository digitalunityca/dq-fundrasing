<?php

namespace App\Actions\Catalogue;

use App\Actions\Catalogue\Concerns\CleansCatalogueText;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\User;
use App\Rules\DistinctName;
use App\Rules\NotTaken;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a category with its sizes (in the given order, each
 * with its one price) and its optional flavour list. A size left out of
 * the list is archived, so past campaigns and orders keep pointing to it.
 * Its tax rules (which tax, from and until which day) are replaced as given.
 */
class SaveCategory
{
    use AsAction;
    use CleansCatalogueText;

    /**
     * @param  array{
     *     name_fr: string, name_en: string, description_fr?: ?string, description_en?: ?string, is_active?: bool,
     *     flavour_ids?: list<int|string>,
     *     tax_rules?: list<array{tax_id: int|string, starts_on: string, ends_on?: ?string}>,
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
        $data['tax_rules'] = array_values(array_map(fn (array $rule): array => [
            'tax_id' => $rule['tax_id'] ?? null,
            'starts_on' => $rule['starts_on'] ?? null,
            'ends_on' => filled($rule['ends_on'] ?? null) ? $rule['ends_on'] : null,
        ], $data['tax_rules'] ?? []));

        Validator::make($data, [
            'name_fr' => ['required', 'string', 'max:255', 'regex:/\pL/u', NotTaken::categoryName('name_fr', $category)],
            'name_en' => ['required', 'string', 'max:255', 'regex:/\pL/u', NotTaken::categoryName('name_en', $category)],
            'description_fr' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'flavour_ids' => ['array'],
            'flavour_ids.*' => ['integer', Rule::exists('flavours', 'id')->withoutTrashed()],
            'sizes' => ['required', 'array', 'min:1', 'max:20'],
            ...$this->sizeRules($data['sizes'], $category),
            'tax_rules' => ['array', 'max:20'],
            'tax_rules.*.tax_id' => ['required', 'integer', Rule::exists('taxes', 'id')->withoutTrashed()],
            'tax_rules.*.starts_on' => ['required', 'date'],
            'tax_rules.*.ends_on' => ['nullable', 'date', 'after_or_equal:tax_rules.*.starts_on'],
        ], [
            'name_fr.regex' => __('The name must contain letters.'),
            'name_en.regex' => __('The name must contain letters.'),
            'sizes.required' => __('Add at least one size.'),
            'sizes.min' => __('Add at least one size.'),
            'sizes.*.price_cents.required' => __('Enter a price, e.g. 39,99.'),
            'sizes.*.price_cents.min' => __('The price must be at least 0,01 $.'),
            'sizes.*.price_cents.max' => __('The price can\'t exceed 9 999,99 $.'),
            'tax_rules.*.ends_on.after_or_equal' => __('The end can\'t be before the start.'),
        ])->after(fn ($validator) => $this->refuseOverlappingTaxRules($validator, $data['tax_rules']))->validate();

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

            // Orders keep a copy of their taxes, so the rules can simply be replaced.
            $category->taxRules()->delete();
            $category->taxRules()->createMany($data['tax_rules']);

            return $category->unsetRelation('sizes')->unsetRelation('taxRules');
        });
    }

    /**
     * The same tax twice over the same days would charge it twice.
     *
     * @param  list<array{tax_id: mixed, starts_on: mixed, ends_on: mixed}>  $rules
     */
    private function refuseOverlappingTaxRules(ValidatorContract $validator, array $rules): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        foreach ($rules as $index => $rule) {
            if (self::overlapsAnother($rule, array_slice($rules, 0, $index))) {
                $validator->errors()->add("tax_rules.{$index}.starts_on", __('This tax already applies on some of these days.'));
            }
        }
    }

    /**
     * Whether one of the other rules charges the same tax on one of the same days.
     *
     * @param  array{tax_id: mixed, starts_on: mixed, ends_on?: mixed}  $rule
     * @param  iterable<array{tax_id: mixed, starts_on: mixed, ends_on?: mixed}>  $others
     */
    public static function overlapsAnother(array $rule, iterable $others): bool
    {
        if (blank($rule['tax_id'] ?? null) || blank($rule['starts_on'] ?? null)) {
            return false;
        }

        $start = Carbon::parse($rule['starts_on'])->toDateString();
        $end = filled($rule['ends_on'] ?? null) ? Carbon::parse($rule['ends_on'])->toDateString() : null;

        foreach ($others as $other) {
            if (blank($other['starts_on'] ?? null) || (int) ($other['tax_id'] ?? 0) !== (int) $rule['tax_id']) {
                continue;
            }

            $otherStart = Carbon::parse($other['starts_on'])->toDateString();
            $otherEnd = filled($other['ends_on'] ?? null) ? Carbon::parse($other['ends_on'])->toDateString() : null;

            if (($otherEnd === null || $otherEnd >= $start) && ($end === null || $end >= $otherStart)) {
                return true;
            }
        }

        return false;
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
