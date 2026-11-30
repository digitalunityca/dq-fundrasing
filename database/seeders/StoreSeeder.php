<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $stores = [
            ['name' => 'DQ Laval', 'address' => '1600 boul. Le Corbusier, Laval, QC', 'contact_email' => 'laval@example.com', 'phone' => '450-555-0101'],
            ['name' => 'DQ Montréal Plateau', 'address' => '4200 rue Saint-Denis, Montréal, QC', 'contact_email' => 'plateau@example.com', 'phone' => '514-555-0102'],
            ['name' => 'DQ Longueuil', 'address' => '825 rue Saint-Laurent O, Longueuil, QC', 'contact_email' => 'longueuil@example.com', 'phone' => '450-555-0103'],
        ];

        foreach ($stores as $store) {
            Store::firstOrCreate(
                ['name' => $store['name']],
                $store + ['opening_hours' => "Lun-Ven 11h-22h\nSam-Dim 11h-23h"],
            );
        }
    }
}
