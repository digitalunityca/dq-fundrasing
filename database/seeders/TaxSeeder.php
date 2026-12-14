<?php

namespace Database\Seeders;

use App\Actions\Taxes\AddQuebecTaxes;
use Illuminate\Database\Seeder;

/** The same taxes as production: TPS, and TVQ on every category from 15 February 2027. */
class TaxSeeder extends Seeder
{
    public function run(): void
    {
        AddQuebecTaxes::run();
    }
}
