<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * "Manage campaigns" covers a campaign's settings, "Manage student codes"
 * its codes and QR cards; both only within the user's own stores.
 */
class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageCampaigns->value);
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $this->managesCampaignsOf($user, $campaign);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageCampaigns->value);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->managesCampaignsOf($user, $campaign);
    }

    public function replicate(User $user, Campaign $campaign): bool
    {
        return $this->managesCampaignsOf($user, $campaign);
    }

    /** A campaign with orders stays, so the organization's totals never change. */
    public function delete(User $user, Campaign $campaign): bool|Response
    {
        if (! $this->managesCampaignsOf($user, $campaign)) {
            return false;
        }

        return $campaign->orders()->exists()
            ? Response::deny(__('A campaign with orders can\'t be archived.'))
            : true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ManageCampaigns->value);
    }

    public function restore(User $user, Campaign $campaign): bool
    {
        return $this->managesCampaignsOf($user, $campaign);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can(Permission::ManageCampaigns->value);
    }

    /** Campaigns are only ever soft-deleted. */
    public function forceDelete(User $user, Campaign $campaign): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /** Generate codes, download the QR archive and send it to the organization. */
    public function manageStudents(User $user, Campaign $campaign): bool
    {
        return $user->can(Permission::ManageStudents->value) && $user->canAccessStore($campaign->store_id);
    }

    private function managesCampaignsOf(User $user, Campaign $campaign): bool
    {
        return $user->can(Permission::ManageCampaigns->value) && $user->canAccessStore($campaign->store_id);
    }
}
