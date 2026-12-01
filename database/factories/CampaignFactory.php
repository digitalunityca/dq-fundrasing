<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Campaign> */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        $saleStart = now()->addWeek()->startOfDay();

        return [
            'organization_id' => Organization::factory(),
            'store_id' => fn (array $attributes) => Organization::find($attributes['organization_id'])->store_id,
            'name' => 'Campagne '.fake()->year(),
            'slug' => Str::slug(fake()->unique()->words(2, true)),
            'sale_starts_on' => $saleStart,
            'sale_ends_on' => $saleStart->copy()->addWeeks(2),
            'pickup_starts_on' => $saleStart->copy()->addWeeks(2)->addDay(),
            'pickup_ends_on' => $saleStart->copy()->addWeeks(2)->addDays(3),
            'earned_percentage' => 20,
            'status' => CampaignStatus::Draft,
        ];
    }
}
