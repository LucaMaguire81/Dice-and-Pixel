<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Follow;
use App\Models\User;

class FollowPolicy
{
    /**
     * R404 (USR): only active authenticated users can follow a campaign.
     */
    public function follow(User $user, Campaign $campaign): bool
    {
        return ($user->status ?? 'active') === 'active';
    }

    /**
     * R405 (USR): only active authenticated users can unfollow a campaign.
     */
    public function unfollow(User $user, Campaign $campaign): bool
    {
        return ($user->status ?? 'active') === 'active';
    }

    /**
     * R407 (USR, OWN): a user can only see the campaigns they follow.
     */
    public function viewOwn(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }

    /**
     * Keep the type usable for calls that pass a Follow model instead of the class.
     */
    public function view(User $user, Follow $follow): bool
    {
        return $user->id === $follow->user_id;
    }
}
