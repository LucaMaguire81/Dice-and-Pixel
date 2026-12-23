<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    /**
     * US45 (USR, OWN): A user may only view their own notifications.
     */
    public function viewOwn(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }

    /**
     * A user may only view a specific notification addressed to them.
     */
    public function view(User $user, Notification $notification): bool
    {
        return $user->id === $notification->user_id;
    }

    /**
     * US46: A user may only mark their own notification as read.
     */
    public function update(User $user, Notification $notification): bool
    {
        return $user->id === $notification->user_id;
    }

    /**
     * US46: A user may only mark all of their own notifications as read.
     */
    public function markAllAsRead(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }
}
