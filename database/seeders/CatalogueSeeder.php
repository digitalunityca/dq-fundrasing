<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Flavour;
use Illuminate\Database\Seeder;

/** Sample catalogue for local development. Prices are placeholders, not the owner's. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $flavours = collect([
            ['Oreo®', 'Oreo®'],
            ['Brownie au chocolat', 'Chocolate Brownie'],
            ['Pâte à biscuits', 'Cookie Dough'],
            ['Reese®', 'Reese®'],
        ])->map(fn (array $names): Flavour => Flavour::firstOrCreate(['name_fr' => $names[0]], ['name_en' => $names[1]]));

        $categories = [
            [
                'name' => ['Gâteaux DQ', 'DQ Cakes'],
                'description' => ['Gâteau glacé à la crème glacée vanille et chocolat, avec croquant au fudge.', 'Vanilla and chocolate ice cream cake with fudge crunch.'],
                'sizes' => [['8 po rond', '8" round', '8 à 10 personnes', 'Serves 8 to 10', 3499], ['10 po rond', '10" round', '12 à 16 personnes', 'Serves 12 to 16', 4499], ['Demi-plaque', 'Half sheet', '20 à 24 personnes', 'Serves 20 to 24', 6999]],
                'designs' => [['Arc-en-ciel', 'Rainbow'], ['Bonne fête', 'Happy Birthday'], ['Ballon de soccer', 'Soccer Ball']],
                'flavours' => false,
            ],
            [
                'name' => ['Gâteaux Blizzard', 'Blizzard Cakes'],
                'description' => ['Votre saveur de Blizzard préférée en gâteau.', 'Your favourite Blizzard flavour, as a cake.'],
                'sizes' => [['8 po rond', '8" round', '8 à 10 personnes', 'Serves 8 to 10', 3999], ['10 po rond', '10" round', '12 à 16 personnes', 'Serves 12 to 16', 4999]],
                'designs' => [['Classique', 'Classic'], ['Confettis', 'Sprinkles']],
                'flavours' => true,
            ],
            [
                'name' => ['Bûches', 'Log Cakes'],
                'description' => ['Bûche glacée pour les fêtes.', 'Holiday ice cream log.'],
                'sizes' => [['Bûche', 'Log', '8 à 10 personnes', 'Serves 8 to 10', 2999]],
                'designs' => [['Bûche des fêtes', 'Holiday Log']],
                'flavours' => false,
            ],
            [
                'name' => ['Treatzza Pizza', 'Treatzza Pizza'],
                'description' => ['Pizza dessert à la crème glacée.', 'Ice cream dessert pizza.'],
                'sizes' => [['12 po', '12"', '8 pointes', '8 slices', 1999]],
                'designs' => [['Smarties®', 'Smarties®']],
                'flavours' => false,
            ],
        ];

        foreach ($categories as $position => $data) {
            $category = Category::firstOrCreate(['name_fr' => $data['name'][0]], [
                'name_en' => $data['name'][1],
                'description_fr' => $data['description'][0],
                'description_en' => $data['description'][1],
                'position' => $position,
            ]);

            foreach ($data['sizes'] as $sizePosition => [$nameFr, $nameEn, $servingsFr, $servingsEn, $price]) {
                $category->sizes()->firstOrCreate(['name_fr' => $nameFr], [
                    'name_en' => $nameEn,
                    'servings_fr' => $servingsFr,
                    'servings_en' => $servingsEn,
                    'price_cents' => $price,
                    'position' => $sizePosition,
                ]);
            }

            foreach ($data['designs'] as $designPosition => [$nameFr, $nameEn]) {
                $category->designs()->firstOrCreate(['name_fr' => $nameFr], ['name_en' => $nameEn, 'position' => $designPosition]);
            }

            if ($data['flavours']) {
                $category->flavours()->syncWithoutDetaching($flavours->pluck('id'));
            }
        }
    }
}
