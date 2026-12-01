<?php

namespace Database\Seeders;

use App\Actions\Campaigns\SaveCampaign;
use App\Actions\Participants\AddParticipants;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample campaigns with participants (local only): one closed (sales over),
 * five open (one without participants), one scheduled and one draft, for
 * schools and other groups. Needs the stores, organizations and catalogue
 * seeders.
 */
class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstWhere('email', 'admin@example.com');
        $categories = Category::with(['sizes', 'flavours', 'designs'])->orderBy('position')->get();

        $designs = $categories->take(2)->flatMap(fn (Category $category) => $category->designs->map(fn ($design): array => [
            'design_id' => $design->id,
            'size_ids' => $category->sizes->modelKeys(),
            'flavour_ids' => $category->flavours->modelKeys(),
        ]))->values()->all();

        $samples = [
            ['École Paul-Bruchési', 'DQ Montréal Plateau', 'paul-bruchesi', 'Automne', today()->subWeeks(5), CampaignStatus::Scheduled, 20],
            ['École primaire Les Explorateurs', 'DQ Laval', 'les-explorateurs', 'Hiver', today()->subWeek(), CampaignStatus::Scheduled, 16],
            ['École Pierre-D\'Iberville', 'DQ Longueuil', 'pierre-d-iberville', 'Noël', today()->subDays(3), CampaignStatus::Scheduled, 18],
            ['Club de soccer FC Laval', 'DQ Laval', 'fc-laval', 'Tournoi d\'été', today()->subDays(10), CampaignStatus::Scheduled, 22],
            ['Collège Charles-Lemoyne', 'DQ Longueuil', 'charles-lemoyne', 'Voyage à Québec', today()->subDays(1), CampaignStatus::Scheduled, 0],
            ['Troupe de théâtre Le Rideau', 'DQ Montréal Plateau', 'le-rideau', 'Spectacle de fin d\'année', today()->subDays(5), CampaignStatus::Scheduled, 12],
            ['École Laurier', 'DQ Montréal Plateau', 'ecole-laurier', 'Printemps', today()->addWeeks(2), CampaignStatus::Scheduled, 24],
            ['École Saint-Martin', 'DQ Laval', 'saint-martin', 'Fête des mères', today()->addMonths(2), CampaignStatus::Draft, 0],
        ];

        foreach ($samples as [$organizationName, $storeName, $slug, $name, $saleStart, $status, $participants]) {
            $organization = Organization::firstWhere('name', $organizationName);
            $store = Store::firstWhere('name', $storeName);

            if ($organization === null || $store === null) {
                continue;
            }

            // Already seeded: only give it its sample participants if it has none (campaigns seeded before participants existed).
            $campaign = Campaign::withTrashed()->firstWhere('slug', $slug);

            if ($campaign !== null) {
                if ($participants > 0 && ! $campaign->participants()->withTrashed()->exists()) {
                    $this->addParticipants($admin, $campaign, $participants);
                }

                continue;
            }

            $campaign = SaveCampaign::run($admin, [
                'store_id' => $store->id,
                'organization_id' => $organization->id,
                'name' => "{$name} {$saleStart->year}",
                'slug' => $slug,
                'message_fr' => 'Merci de nous encourager ! Les profits financent notre projet.',
                'message_en' => 'Thank you for your support! Proceeds fund our project.',
                'sale_starts_on' => $saleStart->toDateString(),
                'sale_ends_on' => $saleStart->copy()->addWeeks(2)->toDateString(),
                'pickup_starts_on' => $saleStart->copy()->addWeeks(2)->addDays(4)->toDateString(),
                'pickup_ends_on' => $saleStart->copy()->addWeeks(2)->addDays(6)->toDateString(),
                'earned_percentage' => $organization->default_earned_percentage,
                'designs' => $designs,
            ]);

            $campaign->update(['status' => $status]);

            if ($participants > 0) {
                $this->addParticipants($admin, $campaign, $participants);
            }
        }
    }

    private function addParticipants(User $admin, Campaign $campaign, int $count): void
    {
        $names = collect();

        while ($names->count() < $count) {
            $names = $names->push(fake('fr_CA')->firstName().' '.fake('fr_CA')->lastName())->unique(fn (string $name): string => AddParticipants::key($name));
        }

        AddParticipants::run($admin, $campaign, $names->implode("\n"));
    }
}
