<?php

namespace App\Actions\Catalogue;

use App\Actions\Catalogue\Concerns\CleansCatalogueText;
use App\Enums\Permission;
use App\Models\Flavour;
use App\Models\User;
use App\Rules\UniqueCatalogueName;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/** Creates or updates a flavour of the shared library. Categories pick theirs from it. */
class SaveFlavour
{
    use AsAction;
    use CleansCatalogueText;

    /** @param  array{name_fr: string, name_en: string}  $data */
    public function handle(User $actor, array $data, ?Flavour $flavour = null): Flavour
    {
        if (! $actor->can(Permission::ManageCatalogue->value)) {
            throw new AuthorizationException(__('You are not allowed to manage the catalogue.'));
        }

        $flavour ??= new Flavour;
        $data = $this->cleanLocalized($data, ['name'], []);

        Validator::make($data, [
            'name_fr' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::flavour('name_fr', $flavour)],
            'name_en' => ['required', 'string', 'max:255', 'regex:/\pL/u', UniqueCatalogueName::flavour('name_en', $flavour)],
        ], [
            'name_fr.regex' => __('The name must contain letters.'),
            'name_en.regex' => __('The name must contain letters.'),
        ])->validate();

        $flavour->fill(Arr::only($data, ['name_fr', 'name_en']))->save();

        return $flavour;
    }
}
