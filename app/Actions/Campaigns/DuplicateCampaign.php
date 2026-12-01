<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\User;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Starts a new draft from a past campaign: same organization, percentage,
 * message, designs with their sizes, flavours and display order, but new
 * name, address and dates, and no participants. Designs archived or
 * made inactive since are left out.
 */
class DuplicateCampaign
{
    use AsAction;

    /**
     * @param  array{name: string, slug: string, sale_starts_on: string, sale_ends_on: string, pickup_starts_on: string, pickup_ends_on: string}  $data
     */
    public function handle(User $actor, Campaign $source, array $data): Campaign
    {
        $source->loadMissing(['designs.design.category', 'designs.sizes', 'designs.flavours']);

        $designs = $source->designs
            ->filter(fn (CampaignDesign $item): bool => (bool) $item->design?->isOffered())
            ->map(fn (CampaignDesign $item): array => [
                'design_id' => $item->design_id,
                'size_ids' => $item->sizes->where('category_id', $item->design->category_id)->modelKeys(),
                'flavour_ids' => $item->flavours->modelKeys(),
            ])
            ->values()
            ->all();

        return SaveCampaign::run($actor, Arr::only($data, [
            'name', 'slug', 'sale_starts_on', 'sale_ends_on', 'pickup_starts_on', 'pickup_ends_on',
        ]) + [
            'store_id' => $source->store_id,
            'organization_id' => $source->organization_id,
            'message_fr' => $source->message_fr,
            'message_en' => $source->message_en,
            'earned_percentage' => $source->earned_percentage,
            'designs' => $designs,
        ]);
    }
}
