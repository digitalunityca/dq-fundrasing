<?php

use App\Actions\Taxes\AddQuebecTaxes;
use App\Models\Category;
use App\Models\OrderTax;
use App\Models\Tax;
use App\Support\SalesTax;
use App\Support\TaxLine;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->tps = Tax::factory()->tps()->create();
    $this->tvq = Tax::factory()->create();
    $this->cakes = Category::factory()->create();
    $this->pizzas = Category::factory()->create();
});

function taxesOn(array $subtotalByCategory, string $day): array
{
    return SalesTax::on($subtotalByCategory, Carbon::parse($day))
        ->map(fn (TaxLine $line): array => [$line->tax->name_fr, $line->taxableCents, $line->amountCents])
        ->all();
}

it('charges a tax from its first day, through its last day, and not after', function () {
    $this->cakes->taxRules()->create(['tax_id' => $this->tvq->id, 'starts_on' => '2027-02-15', 'ends_on' => '2027-12-31']);

    expect(taxesOn([$this->cakes->id => 10000], '2027-02-14'))->toBe([])
        ->and(taxesOn([$this->cakes->id => 10000], '2027-02-15'))->toBe([['TVQ', 10000, 998]])
        ->and(taxesOn([$this->cakes->id => 10000], '2027-12-31'))->toBe([['TVQ', 10000, 998]])
        ->and(taxesOn([$this->cakes->id => 10000], '2028-01-01'))->toBe([]);
});

it('counts each tax on the categories carrying it, before any other tax, rounded half up once', function () {
    $this->cakes->taxRules()->create(['tax_id' => $this->tvq->id, 'starts_on' => '2027-02-15']);
    $this->cakes->taxRules()->create(['tax_id' => $this->tps->id, 'starts_on' => '2027-01-01']);
    $this->pizzas->taxRules()->create(['tax_id' => $this->tvq->id, 'starts_on' => '2027-02-15']);

    // TPS on the cakes only; TVQ on both, on the price before TPS: 7998 × 9,975 % = 797,8 → 798.
    expect(taxesOn([$this->cakes->id => 3999, $this->pizzas->id => 3999], '2027-03-01'))->toBe([
        ['TPS', 3999, 200],
        ['TVQ', 7998, 798],
    ]);
});

it('stops charging a deleted tax', function () {
    $this->cakes->taxRules()->create(['tax_id' => $this->tvq->id, 'starts_on' => '2027-02-15']);
    $this->tvq->delete();

    expect(taxesOn([$this->cakes->id => 10000], '2027-03-01'))->toBe([]);
});

it('rounds exactly and labels the rate in each language', function () {
    expect($this->tvq->amountOn(4999))->toBe(499) // 498,65 → 499
        ->and($this->tvq->amountOn(2000))->toBe(200) // 199,5 → 200
        ->and($this->tps->amountOn(3999))->toBe(200) // 199,95 → 200
        ->and($this->tvq->label('fr'))->toBe("TVQ (9,975\u{00A0}%)")
        ->and($this->tvq->label('en'))->toBe('QST (9.975%)')
        ->and($this->tps->rateLabel('fr'))->toBe("5\u{00A0}%")
        ->and((new OrderTax(['name_fr' => 'TVQ', 'name_en' => 'QST', 'rate' => '9.975']))->label('en'))->toBe('QST (9.975%)');
});

it('sets up TPS and TVQ, with TVQ on every category from 15 February 2027, once', function () {
    Tax::query()->forceDelete();

    AddQuebecTaxes::run();
    AddQuebecTaxes::run();

    expect(Tax::orderBy('position')->get()->map->only(['name_fr', 'rate'])->all())->toBe([
        ['name_fr' => 'TPS', 'rate' => '5.000'],
        ['name_fr' => 'TVQ', 'rate' => '9.975'],
    ])
        ->and($this->cakes->taxRules()->sole()->starts_on->toDateString())->toBe('2027-02-15')
        ->and($this->cakes->taxRules()->sole()->tax->name_fr)->toBe('TVQ')
        ->and($this->pizzas->taxRules()->count())->toBe(1);
});
