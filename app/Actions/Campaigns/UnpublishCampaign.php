<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/** Takes a published campaign back to draft, only while its sales haven't started. */
class UnpublishCampaign
{
    use AsAction;

    public function handle(User $actor, Campaign $campaign): Campaign
    {
        if (! $actor->can('update', $campaign)) {
            throw new AuthorizationException(__('This campaign belongs to a store you do not manage.'));
        }

        if ($campaign->currentStatus() !== CampaignStatus::Scheduled) {
            throw ValidationException::withMessages(['status' => __('Only a campaign whose sales haven\'t started can go back to draft.')]);
        }

        $campaign->update(['status' => CampaignStatus::Draft]);

        return $campaign;
    }
}
