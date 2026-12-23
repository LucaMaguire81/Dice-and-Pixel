<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\User;

class ContributionPolicy
{
    /**
     * R401 / R402 (USR): active authenticated users may contribute to campaigns
     * they do not own.
     */
    public function create(User $user, Campaign $campaign): bool
    {
        return ($user->status ?? 'active') === 'active'
            && ! $campaign->isManagedBy($user);
    }

    /**
     * R406 (USR, OWN): a user can only see their own contribution history.
     */
    public function viewOwn(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }

    /**
     * US36 (USR, OWN): a creator can only view contributions made to their own campaigns.
     */
    public function viewOwnCampaignContributions(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }

    /**
     * US23 (OWN): only the active owner of a contribution can toggle its anonymity.
     */
    public function updateVisibility(User $user, Contribution $contribution): bool
    {
        return ($user->status ?? 'active') === 'active'
            && $contribution->user_id !== null
            && $user->id === $contribution->user_id;
    }

    /**
     * Keep the type usable for calls that pass the model instead of the class.
     */
    public function view(User $user, Contribution $contribution): bool
    {
        return $user->id === $contribution->user_id;
    }
}
