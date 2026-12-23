<?php

namespace App\Policies;

use App\Models\AccountAppeal;
use App\Models\User;

class AccountAppealPolicy
{
    /**
     * US07 (ADM): only active administrators may list suspension appeals.
     */
    public function viewAny(User $user): bool
    {
        return $this->isActiveAdministrator($user);
    }

    /**
     * US07 (ADM): only active administrators may decide an appeal.
     */
    public function review(User $user, AccountAppeal $appeal): bool
    {
        return $this->isActiveAdministrator($user);
    }

    /**
     * Administrators are represented by an `administrator` row whose user account
     * is active; User::isAdmin() is the single source of truth for that rule.
     */
    private function isActiveAdministrator(User $user): bool
    {
        return $user->isAdmin();
    }
}
