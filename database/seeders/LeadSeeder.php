<?php

namespace Database\Seeders;

use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Seeder;

/** A few campaign requests at different stages, to try the follow-up screens. */
class LeadSeeder extends Seeder
{
    public function run(): void
    {
        $leads = [
            ['Comité de parents École des Cèdres', GroupType::School, 'Laval', LeadStatus::New, 'Printemps 2027', 'Nous voulons financer la sortie de fin d\'année.'],
            ['Chorale Les Voix du Plateau', GroupType::ArtsGroup, 'Montréal', LeadStatus::New, 'Décembre', null],
            ['Club de hockey mineur Longueuil', GroupType::SportsTeam, 'Longueuil', LeadStatus::Contacted, 'Février 2027', 'Environ 3 équipes, tournoi à Québec.'],
            ['Finissants 2027 Polyvalente Saint-Jérôme', GroupType::SchoolTrip, 'Saint-Jérôme', LeadStatus::Qualified, 'Avril-mai 2027', 'Voyage à New York.'],
            ['Maison des jeunes Le Repère', GroupType::Community, 'Laval', LeadStatus::Lost, null, null],
        ];

        foreach ($leads as [$name, $type, $city, $status, $period, $message]) {
            if (Lead::withTrashed()->where('organization_name', $name)->exists()) {
                continue;
            }

            Lead::factory()->create([
                'organization_name' => $name,
                'group_type' => $type,
                'city' => $city,
                'status' => $status,
                'desired_period' => $period,
                'message' => $message,
            ]);
        }
    }
}
