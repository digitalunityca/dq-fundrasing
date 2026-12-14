<?php

namespace App\Actions\Taxes;

use App\Actions\Catalogue\Concerns\CleansCatalogueText;
use App\Enums\Permission;
use App\Models\Tax;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a sales tax. A new rate applies to orders placed from
 * now on; orders already placed keep the rate they were charged.
 */
class SaveTax
{
    use AsAction;
    use CleansCatalogueText;

    /** @param  array{name_fr: string, name_en: string, rate: string|int|float}  $data */
    public function handle(User $actor, array $data, ?Tax $tax = null): Tax
    {
        if (! $actor->can(Permission::ManageCatalogue->value)) {
            throw new AuthorizationException(__('You are not allowed to manage the catalogue.'));
        }

        $tax ??= new Tax;
        $data = $this->cleanLocalized($data, ['name'], []);
        $data['rate'] = Money::normalize($data['rate'] ?? null);

        Validator::make($data, [
            'name_fr' => ['required', 'string', 'max:50', Rule::unique('taxes', 'name_fr')->ignore($tax)->withoutTrashed()],
            'name_en' => ['required', 'string', 'max:50', Rule::unique('taxes', 'name_en')->ignore($tax)->withoutTrashed()],
            'rate' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:100'],
        ], [
            'name_fr.unique' => __('Another tax has this name.'),
            'name_en.unique' => __('Another tax has this name.'),
            'rate.*' => __('Enter a rate in percent, e.g. 9,975.'),
        ])->validate();

        $tax->fill(Arr::only($data, ['name_fr', 'name_en', 'rate']));

        if (! $tax->exists) {
            $tax->position = (int) Tax::withTrashed()->max('position') + 1;
        }

        $tax->save();

        return $tax;
    }
}
