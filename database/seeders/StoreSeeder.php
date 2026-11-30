<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $hours = [
            'opening_hours_fr' => "Lundi – vendredi : 11 h – 22 h\nSamedi – dimanche : 11 h – 23 h",
            'opening_hours_en' => "Monday – Friday: 11 a.m. – 10 p.m.\nSaturday – Sunday: 11 a.m. – 11 p.m.",
            'pickup_instructions_fr' => 'Présentez votre courriel de confirmation au comptoir.',
            'pickup_instructions_en' => 'Show your confirmation email at the counter.',
        ];

        $stores = [
            ['name' => 'DQ Laval', 'address' => '1600 boul. Le Corbusier', 'city' => 'Laval', 'postal_code' => 'H7S 1Y9', 'contact_email' => 'laval@example.com', 'phone' => '450-555-0101'],
            ['name' => 'DQ Montréal Plateau', 'address' => '4200 rue Saint-Denis', 'city' => 'Montréal', 'postal_code' => 'H2J 2K8', 'contact_email' => 'plateau@example.com', 'phone' => '514-555-0102'],
            ['name' => 'DQ Longueuil', 'address' => '825 rue Saint-Laurent O', 'city' => 'Longueuil', 'postal_code' => 'J4K 2V1', 'contact_email' => 'longueuil@example.com', 'phone' => '450-555-0103'],
        ];

        foreach ($stores as $store) {
            $model = Store::updateOrCreate(['name' => $store['name']], $store + $hours + ['province' => 'QC']);
            $model->update(['map_url' => $model->mapSearchUrl()]);
        }
    }
}
