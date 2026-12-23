<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    // R203 (PUB / OWN): Active or finished campaigns are public; archived/suspended only visible to owner
    public function view(?User $user, Campaign $campaign): bool
    {
        if (in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true)) {
            return true;
        }

        return $user !== null && $campaign->isManagedBy($user);
    }

    // US21 / R301, R302 (USR): Only active authenticated accounts can create campaigns
    public function create(User $user): bool
    {
        return ($user->status ?? 'active') === 'active';
    }

    // US32 / R303, R304 (OWN / US39): Primary creator or active collaborators can edit the campaign
    public function update(User $user, Campaign $campaign): bool
    {
        return $campaign->isManagedBy($user)
            && ($user->status ?? 'active') === 'active';
    }

    // US33 / R305 (OWN): Only the active primary campaign creator can delete or archive the campaign
    public function delete(User $user, Campaign $campaign): bool
    {
        if ($campaign->isOfficialPlatform()) {
            return false;
        }

        return $user->id === $campaign->user_id
            && ($user->status ?? 'active') === 'active';
    }

    // US34 / R306 (OWN / US39): Primary creator or active collaborators can post progress updates
    public function postUpdate(User $user, Campaign $campaign): bool
    {
        return $campaign->isManagedBy($user)
            && ($user->status ?? 'active') === 'active';
    }

    // R307 (USR, OWN): A user can only view their own created campaigns list
    public function viewOwn(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }

    // US31 (OWN / US39): Primary creator or collaborators can view the backers list of the campaign
    public function viewBackers(User $user, Campaign $campaign): bool
    {
        return $campaign->isManagedBy($user);
    }

    // US39 (OWN): Only the active primary campaign creator can manage collaborators
    public function manageCollaborators(User $user, Campaign $campaign): bool
    {
        return $user->id === $campaign->user_id
            && ($user->status ?? 'active') === 'active';
    }

    // US50 (OWN): Only the active campaign creator can pay the opening fee
    public function payOpeningFee(User $user, Campaign $campaign): bool
    {
        return $user->id === $campaign->user_id
            && ($user->status ?? 'active') === 'active';
    }

    // US41 / R501-R502 (ADM): Only administrators can access the admin campaign dashboard/list
    public function viewAnyAdmin(User $user): bool
    {
        return $user->isAdmin();
    }

    // US41 / R503 (ADM): Only administrators can moderate campaign status
    public function moderate(User $user, Campaign $campaign): bool
    {
        return $user->isAdmin();
    }

    // US41 / R504 (ADM): Only administrators can delete or suspend campaigns from moderation
    public function adminDelete(User $user, Campaign $campaign): bool
    {
        if ($campaign->isOfficialPlatform()) {
            return false;
        }

        return $user->isAdmin();
    }
}
