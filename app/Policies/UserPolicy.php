<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * R106 (USR): any authenticated user can view a user profile.
     */
    public function view(User $authUser, User $targetUser): bool
    {
        return true;
    }

    /**
     * R107 / R108 (USR, OWN): only the active owner of the profile can edit it.
     */
    public function update(User $authUser, User $targetUser): bool
    {
        return $authUser->id === $targetUser->id
            && ($authUser->status ?? 'active') === 'active';
    }

    /**
     * US30 (R109): only the active owner of the account can delete it.
     */
    public function delete(User $authUser, User $targetUser): bool
    {
        return $authUser->id === $targetUser->id
            && ($authUser->status ?? 'active') === 'active';
    }
}
