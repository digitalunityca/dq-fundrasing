<?php

namespace App\Support;

use App\Models\CategoryTax;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The taxes on a sale, from the categories sold and the day of the sale
 * (the day the order is placed, in the app's time zone). Each tax applies
 * to the subtotal of the categories carrying it that day, and is rounded
 * to the cent once for the whole sale. TPS and TVQ are both counted on
 * the price before any tax, as in Quebec since 2013.
 */
class SalesTax
{
    /**
     * @param  array<int, int>  $subtotalByCategory  cents, keyed by category id
     * @return Collection<int, TaxLine> in the taxes' order
     */
    public static function on(array $subtotalByCategory, CarbonInterface $day): Collection
    {
        $subtotalByCategory = array_filter($subtotalByCategory, fn (int $cents): bool => $cents > 0);

        if ($subtotalByCategory === []) {
            return collect();
        }

        return CategoryTax::query()
            ->whereIn('category_id', array_keys($subtotalByCategory))
            ->inEffectOn($day)
            ->whereHas('tax')
            ->with('tax')
            ->get()
            ->groupBy('tax_id')
            ->map(function (Collection $rules) use ($subtotalByCategory): TaxLine {
                $tax = $rules->first()->tax;
                $taxable = $rules->pluck('category_id')->unique()->sum(fn (int $categoryId): int => $subtotalByCategory[$categoryId]);

                return new TaxLine($tax, $taxable, $tax->amountOn($taxable));
            })
            ->sortBy([fn (TaxLine $a, TaxLine $b): int => [$a->tax->position, $a->tax->id] <=> [$b->tax->position, $b->tax->id]])
            ->values();
    }

}
