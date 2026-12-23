<?php

namespace App\Support;

use App\Events\NotificationCreated;
use App\Mail\CampaignNotificationMail;
use App\Models\Campaign;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class NotificationDispatcher
{
    /**
     * Persist a notification, broadcast it over the user's private channel and
     * send the matching e-mail (US48). Mail and broadcast failures never break
     * the caller's main operation.
     */
    public static function dispatch(string $type, int $userId, ?int $campaignId = null): Notification
    {
        $notification = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => $type,
            'user_id' => $userId,
            'campaign_id' => $campaignId,
        ]);

        try {
            event(new NotificationCreated($notification));
        } catch (\Throwable) {
            // Keep database persistence intact when the broadcaster is unreachable.
        }

        self::sendEmail($notification);

        return $notification;
    }

    /**
     * US48: mirror the in-app notification by e-mail to an active user with a
     * known address.
     */
    private static function sendEmail(Notification $notification): void
    {
        try {
            $user = User::find($notification->user_id);

            if ($user === null || ($user->status ?? 'active') !== 'active') {
                return;
            }

            $campaignTitle = null;

            if ($notification->campaign_id !== null) {
                $campaignTitle = Campaign::find($notification->campaign_id)?->title;
            }

            Mail::to($user->email)->queue(
                new CampaignNotificationMail($notification->type, $campaignTitle, $notification->campaign_id),
            );
        } catch (\Throwable $exception) {
            Log::warning('Notification email could not be dispatched', [
                'notification_id' => $notification->id,
                'exception_type' => get_class($exception),
            ]);
        }
    }
}
