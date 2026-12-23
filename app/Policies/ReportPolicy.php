<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * US26: Active authenticated users may report publicly visible campaigns
     * they do not own.
     */
    public function create(User $user, Campaign $campaign): bool
    {
        if ($campaign->isOfficialPlatform()) {
            return false;
        }

        return ($user->status ?? 'active') === 'active'
            && ! $campaign->isManagedBy($user)
            && in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true);
    }

    /**
     * R505 (ADM): only active administrators may list reports.
     */
    public function viewAny(User $user): bool
    {
        return $this->isActiveAdministrator($user);
    }

    /**
     * R506 (ADM): only active administrators may review a report.
     */
    public function review(User $user, Report $report): bool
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
