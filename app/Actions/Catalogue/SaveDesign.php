<?php

namespace App\Actions\Catalogue;

use App\Actions\Catalogue\Concerns\CleansCatalogueText;
use App\Enums\Permission;
use App\Models\Design;
use App\Models\User;
use App\Rules\UniqueCatalogueName;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/** Creates or updates a design. Its sizes, prices and flavours come from its category. */
class SaveDesign
{
    use AsAction;
    use CleansCatalogueText;

    /**
     * @param  array{category_id: int|string, name_fr: string, name_en: string, description_fr?: ?string, description_en?: ?string, is_active?: bool}  $data
     */
    public function handle(User $actor, array $data, ?Design $design = null): Design
    {
        if (! $actor->can(Permission::ManageCatalogue->value)) {
            throw new AuthorizationException(__('You are not allowed to manage the catalogue.'));
        }

        $design ??= new Design;
        $data = $this->cleanLocalized($data);
        $categoryId = $data['category_id'] ?? null;

        Validator::make($data, [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->withoutTrashed()],
            'name_fr' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::design('name_fr', $categoryId, $design)],
            'name_en' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::design('name_en', $categoryId, $design)],
            'description_fr' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name_fr.regex' => __('The name must contain letters.'),
            'name_en.regex' => __('The name must contain letters.'),
        ])->validate();

        $design->fill(Arr::only($data, ['category_id', 'name_fr', 'name_en', 'description_fr', 'description_en', 'is_active']));

        // A new design, or one moved to another category, goes last in its category.
        if (! $design->exists || $design->isDirty('category_id')) {
            $design->position = (int) Design::withTrashed()->where('category_id', $design->category_id)->max('position') + 1;
        }

        $design->save();

        return $design;
    }
}
