<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * US25 / R403 (USR): active authenticated users may comment on publicly
     * visible campaigns. Archived and suspended campaigns cannot receive comments.
     */
    public function create(User $user, Campaign $campaign): bool
    {
        return ($user->status ?? 'active') === 'active'
            && in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true);
    }

    /**
     * US37: only the campaign creator can see the comments posted on their
     * campaigns, and only while their account is active.
     */
    public function viewOwnCampaignComments(User $user, User $owner): bool
    {
        return $user->id === $owner->id
            && ($user->status ?? 'active') === 'active';
    }

    /**
     * Keep the type usable for calls that pass the model instead of the class.
     */
    public function view(User $user, Comment $comment): bool
    {
        return ($user->status ?? 'active') === 'active';
    }
}
