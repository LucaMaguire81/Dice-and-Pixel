<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public const TYPES = [
        'campaignUpdate',
        'campaignStatus',
        'contribution',
        'comment',
        'report',
    ];

    // A5/A6 schema uses a singular table name and only a `date` column.
    protected $table = 'notification';

    public $timestamps = false;

    protected $fillable = [
        'date',
        'is_read',
        'type',
        'user_id',
        'campaign_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * Human-readable label for each notification_type enum value.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'campaignUpdate' => 'Campaign update',
            'campaignStatus' => 'Campaign status',
            'contribution' => 'New contribution',
            'comment' => 'New comment',
            'report' => 'Moderation report',
            default => 'Notification',
        };
    }

    /**
     * Bootstrap icon class matching the notification type.
     */
    public function iconClass(): string
    {
        return match ($this->type) {
            'campaignUpdate' => 'bi-newspaper',
            'campaignStatus' => 'bi-megaphone',
            'contribution' => 'bi-cash-coin',
            'comment' => 'bi-chat-dots',
            'report' => 'bi-flag',
            default => 'bi-bell',
        };
    }

    /**
     * Short contextual message describing the notification.
     */
    public function message(): string
    {
        $title = $this->campaign?->title;

        return match ($this->type) {
            'campaignUpdate' => $title
                ? "A new progress update was posted on \"{$title}\"."
                : 'A campaign you follow posted a new progress update.',
            'campaignStatus' => $title
                ? "The status of \"{$title}\" has changed."
                : 'A campaign you follow changed status.',
            'contribution' => $title
                ? "Your campaign \"{$title}\" received a new contribution."
                : 'One of your campaigns received a new contribution.',
            'comment' => $title
                ? "A new comment was posted on \"{$title}\"."
                : 'One of your campaigns received a new comment.',
            'report' => $title
                ? "A new moderation report was submitted for \"{$title}\"."
                : 'A new moderation report is awaiting review.',
            default => 'You have a new notification.',
        };
    }

    /**
     * Safe destination URL for the recipient (avoids 403 links on non-public campaigns).
     */
    public function targetUrl(?User $viewer = null): ?string
    {
        if ($this->type === 'report' && $viewer?->isAdmin()) {
            return route('admin.reports.index');
        }

        if (! $this->campaign) {
            return null;
        }

        $isPublic = in_array($this->campaign->status, ['active', 'successful', 'unsuccessful'], true);
        $isOwner = $viewer !== null && $viewer->id === $this->campaign->user_id;

        if (! $isPublic && ! $isOwner) {
            return null;
        }

        return route('campaigns.show', $this->campaign->id);
    }

    /**
     * JSON representation shared by the notifications API and Pusher broadcasts.
     *
     * @return array<string, mixed>
     */
    public function toPayload(?User $viewer = null): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'message' => $this->message(),
            'is_read' => (bool) $this->is_read,
            'date' => $this->date?->toIso8601String(),
            'campaign_id' => $this->campaign_id,
            'campaign_title' => $this->campaign?->title,
            'url' => $this->targetUrl($viewer),
        ];
    }
}
