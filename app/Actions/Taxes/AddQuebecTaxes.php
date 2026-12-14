<?php

namespace App\Actions\Taxes;

use App\Models\Category;
use App\Models\Tax;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sets up the Quebec sales taxes, TPS (5 %) and TVQ (9,975 %), and adds
 * TVQ to every category from 15 February 2027, the day Quebec ends the
 * TVQ exemption on frozen desserts (Oleg, 2026-12-14). TPS is created but
 * given to no category. Safe to run again: an existing tax or a category
 * already carrying TVQ is left as it is.
 */
class AddQuebecTaxes
{
    use AsAction;

    public const string TVQ_STARTS_ON = '2027-02-15';

    public function handle(): void
    {
        DB::transaction(function (): void {
            self::tax('TPS', 'GST', '5.000', 1);
            $tvq = self::tax('TVQ', 'QST', '9.975', 2);

            Category::query()
                ->whereDoesntHave('taxRules', fn ($rules) => $rules->where('tax_id', $tvq->id))
                ->each(fn (Category $category) => $category->taxRules()->create([
                    'tax_id' => $tvq->id,
                    'starts_on' => self::TVQ_STARTS_ON,
                ]));
        });
    }

    private static function tax(string $nameFr, string $nameEn, string $rate, int $position): Tax
    {
        return Tax::withTrashed()->where('name_fr', $nameFr)->first()
            ?? Tax::create(['name_fr' => $nameFr, 'name_en' => $nameEn, 'rate' => $rate, 'position' => $position]);
    }
}
