<?php

use App\Actions\Catalogue\SaveCategory;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Flavour;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

function categoryData(array $overrides = []): array
{
    return array_replace([
        'name_fr' => 'Gâteaux Blizzard',
        'name_en' => 'Blizzard Cakes',
        'sizes' => [
            ['name_fr' => '8 po rond', 'name_en' => '8" round', 'servings_fr' => '8 à 10 personnes', 'servings_en' => 'Serves 8 to 10', 'price' => '39,99'],
            ['name_fr' => '10 po rond', 'name_en' => '10" round', 'price' => '49.99'],
        ],
    ], $overrides);
}

it('creates a category with its sizes in order, prices in cents, and its flavours', function () {
    $flavour = Flavour::factory()->create();

    $category = SaveCategory::run($this->admin, categoryData(['flavour_ids' => [$flavour->id]]));

    expect($category->sizes->map->only(['name_fr', 'price_cents', 'position'])->all())->toBe([
        ['name_fr' => '8 po rond', 'price_cents' => 3999, 'position' => 0],
        ['name_fr' => '10 po rond', 'price_cents' => 4999, 'position' => 1],
    ])->and($category->flavours->modelKeys())->toBe([$flavour->id]);
});

it('updates sizes in place, reorders them and archives the ones removed', function () {
    $category = SaveCategory::run($this->admin, categoryData());
    [$small, $large] = $category->sizes;

    SaveCategory::run($this->admin, categoryData(['sizes' => [
        ['id' => $large->id, 'name_fr' => '10 po rond', 'name_en' => '10" round', 'price' => '54,99'],
        ['name_fr' => 'Demi-plaque', 'name_en' => 'Half sheet', 'price' => '69,99'],
    ]]), $category);

    expect($category->sizes()->pluck('price_cents', 'name_fr')->all())->toBe(['10 po rond' => 5499, 'Demi-plaque' => 6999])
        ->and($large->fresh()->position)->toBe(0)
        ->and($small->fresh()->trashed())->toBeTrue();
});

it('refuses a name another category has, ignoring case, accents and spacing', function () {
    Category::factory()->create(['name_fr' => 'Gâteaux Blizzard']);

    SaveCategory::run($this->admin, categoryData(['name_fr' => ' gateaux   BLIZZARD ']));
})->throws(ValidationException::class, 'Une autre catégorie porte déjà ce nom.');

it('points to the archived category that has the name', function () {
    Category::factory()->create(['name_en' => 'Blizzard Cakes'])->delete();

    SaveCategory::run($this->admin, categoryData());
})->throws(ValidationException::class, 'Une catégorie archivée porte déjà ce nom. Restaurez-la plutôt.');

it('rejects bad sizes', function (array $sizes, string $error) {
    expect(fn () => SaveCategory::run($this->admin, categoryData(['sizes' => $sizes])))
        ->toThrow(ValidationException::class, $error);
})->with([
    'none' => [[], 'Ajoutez au moins un format.'],
    'twice the same name' => [[
        ['name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => '39,99'],
        ['name_fr' => '8 PO  Rond', 'name_en' => '8 inch round', 'price' => '49,99'],
    ], 'Deux formats portent le même nom.'],
    'no price' => [[['name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => 'abc']], 'Entrez un prix, par exemple 39,99.'],
    'free' => [[['name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => '0']], 'Le prix doit être d\'au moins 0,01 $.'],
]);

it('refuses an archived flavour', function () {
    $flavour = Flavour::factory()->create();
    $flavour->delete();

    SaveCategory::run($this->admin, categoryData(['flavour_ids' => [$flavour->id]]));
})->throws(ValidationException::class);

it('refuses a size of another category', function () {
    $foreignSize = SaveCategory::run($this->admin, categoryData(['name_fr' => 'Bûches', 'name_en' => 'Log Cakes']))->sizes->first();
    $category = SaveCategory::run($this->admin, categoryData());

    SaveCategory::run($this->admin, categoryData(['sizes' => [
        ['id' => $foreignSize->id, 'name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => '39,99'],
    ]]), $category);
})->throws(ValidationException::class);

it('is reserved to whoever manages the catalogue', function () {
    $manager = User::factory()->create()->assignRole(Role::Manager);

    SaveCategory::run($manager, categoryData());
})->throws(AuthorizationException::class);

it('replaces the category\'s tax rules as given', function () {
    $tvq = Tax::factory()->create();
    $tps = Tax::factory()->tps()->create();

    $category = SaveCategory::run($this->admin, categoryData(['tax_rules' => [
        ['tax_id' => $tvq->id, 'starts_on' => '2027-02-15', 'ends_on' => ''],
    ]]));
    SaveCategory::run($this->admin, categoryData(['tax_rules' => [
        ['tax_id' => (string) $tvq->id, 'starts_on' => '2027-02-15', 'ends_on' => null],
        ['tax_id' => (string) $tps->id, 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30'],
    ]]), $category);

    expect($category->taxRules()->get()->map(fn ($rule): array => [$rule->tax_id, $rule->starts_on->toDateString(), $rule->ends_on?->toDateString()])->all())->toBe([
        [$tps->id, '2027-01-01', '2027-06-30'],
        [$tvq->id, '2027-02-15', null],
    ]);
});

it('refuses the same tax twice on the same days, and an end before the start', function (array $rules, string $error) {
    $tvq = Tax::factory()->create();

    expect(fn () => SaveCategory::run($this->admin, categoryData(['tax_rules' => array_map(fn (array $rule): array => ['tax_id' => $tvq->id] + $rule, $rules)])))
        ->toThrow(ValidationException::class, $error);
})->with([
    'overlap' => [[['starts_on' => '2027-02-15', 'ends_on' => null], ['starts_on' => '2027-06-01', 'ends_on' => '2027-06-30']], 'Cette taxe s\'applique déjà à certains de ces jours.'],
    'end before start' => [[['starts_on' => '2027-02-15', 'ends_on' => '2027-02-14']], 'La fin ne peut pas être avant le début.'],
]);
