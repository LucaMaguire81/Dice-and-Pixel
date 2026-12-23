<?php

namespace App\Policies;

use App\Models\User;

class CampaignUpdatePolicy
{
    /**
     * US38: a user may only read the updates feed of their own participation
     * history, and only while their account is active.
     */
    public function viewParticipating(User $user, User $owner): bool
    {
        return $user->id === $owner->id
            && ($user->status ?? 'active') === 'active';
    }
}
