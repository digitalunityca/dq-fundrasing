<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Publishes a draft: the shop goes live on its subdomain (an info page
 * until sales open) and its organization and subdomain are locked.
 */
class PublishCampaign
{
    use AsAction;

    public function handle(User $actor, Campaign $campaign): Campaign
    {
        if (! $actor->can('update', $campaign)) {
            throw new AuthorizationException(__('This campaign belongs to a store you do not manage.'));
        }

        if (! $campaign->isDraft()) {
            throw ValidationException::withMessages(['status' => __('Only a draft campaign can be published.')]);
        }

        if ($campaign->sale_ends_on->lt(today())) {
            throw ValidationException::withMessages(['sale_ends_on' => __('The sale period is over. Change the dates before publishing.')]);
        }

        if (! $campaign->designs()->exists()) {
            throw ValidationException::withMessages(['designs' => __('Add at least one design.')]);
        }

        $campaign->update(['status' => CampaignStatus::Scheduled]);

        return $campaign;
    }
}
