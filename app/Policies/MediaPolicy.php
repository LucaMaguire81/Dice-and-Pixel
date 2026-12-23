<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    /**
     * US35 (OWN): Only the active campaign creator can manage media on their campaign.
     */
    public function manage(User $user, Campaign $campaign): bool
    {
        return $campaign->isManagedBy($user)
            && ($user->status ?? 'active') === 'active';
    }

    /**
     * US35 / US39 (OWN): Only the active campaign creator or collaborators can delete media from the campaign.
     */
    public function delete(User $user, Media $media, Campaign $campaign): bool
    {
        return $media->campaign_id === $campaign->id
            && $campaign->isManagedBy($user)
            && ($user->status ?? 'active') === 'active';
    }
}
