<?php

namespace Database\Seeders;

use App\Actions\Campaigns\SaveCampaign;
use App\Actions\Participants\AddParticipants;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample campaigns with participants (local only): one closed (sales over),
 * one open, one scheduled and one draft. Needs the stores, organizations and
 * catalogue seeders.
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
            ['École Paul-Bruchési', 'paul-bruchesi', 'Automne', today()->subWeeks(5), CampaignStatus::Scheduled, 20],
            ['École primaire Les Explorateurs', 'les-explorateurs', 'Hiver', today()->subWeek(), CampaignStatus::Scheduled, 16],
            ['École Laurier', 'ecole-laurier', 'Printemps', today()->addWeeks(2), CampaignStatus::Scheduled, 24],
            ['École Saint-Martin', 'saint-martin', 'Fête des mères', today()->addMonths(2), CampaignStatus::Draft, 0],
        ];

        foreach ($samples as [$organizationName, $slug, $name, $saleStart, $status, $participants]) {
            $organization = Organization::firstWhere('name', $organizationName);

            if ($organization === null || Campaign::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }

            $campaign = SaveCampaign::run($admin, [
                'organization_id' => $organization->id,
                'name' => "{$name} {$saleStart->year}",
                'slug' => $slug,
                'message_fr' => 'Merci d\'encourager nos élèves ! Les profits financent la sortie de fin d\'année.',
                'message_en' => 'Thank you for supporting our students! Proceeds fund the end-of-year trip.',
                'sale_starts_on' => $saleStart->toDateString(),
                'sale_ends_on' => $saleStart->copy()->addWeeks(2)->toDateString(),
                'pickup_starts_on' => $saleStart->copy()->addWeeks(2)->addDays(4)->toDateString(),
                'pickup_ends_on' => $saleStart->copy()->addWeeks(2)->addDays(6)->toDateString(),
                'earned_percentage' => $organization->default_earned_percentage,
                'designs' => $designs,
            ]);

            $campaign->update(['status' => $status]);

            if ($participants > 0) {
                $names = collect();

                while ($names->count() < $participants) {
                    $names = $names->push(fake('fr_CA')->firstName().' '.fake('fr_CA')->lastName())->unique(fn (string $name): string => AddParticipants::key($name));
                }

                AddParticipants::run($admin, $campaign, $names->implode("\n"));
            }
        }
    }
}
