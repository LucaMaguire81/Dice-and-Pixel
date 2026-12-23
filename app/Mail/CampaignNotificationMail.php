<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * US48: e-mail notification sent alongside an in-app notification
 * (new campaign update, contribution, comment, report or status change).
 */
class CampaignNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Human-readable copy for each notification type.
     *
     * @var array<string, string>
     */
    private const HEADLINES = [
        'campaignUpdate' => 'New update on a campaign you follow',
        'contribution' => 'New contribution to your campaign',
        'comment' => 'New comment on your campaign',
        'report' => 'New report awaiting review',
        'campaignStatus' => 'Campaign status updated',
    ];

    /**
     * @param  string  $type  One of Notification::TYPES.
     * @param  string|null  $campaignTitle  Title of the related campaign, when any.
     * @param  int|null  $campaignId  Id used to build the campaign link, when any.
     */
    public function __construct(
        public string $type,
        public ?string $campaignTitle = null,
        public ?int $campaignId = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = self::HEADLINES[$this->type] ?? 'New notification on Dice & Pixel';

        if ($this->campaignTitle !== null && $this->type !== 'report') {
            $subject .= ': '.$this->campaignTitle;
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
            with: [
                'headline' => self::HEADLINES[$this->type] ?? 'New notification',
                'campaignTitle' => $this->campaignTitle,
                'campaignUrl' => $this->campaignId !== null
                    ? route('campaigns.show', $this->campaignId)
                    : null,
            ],
        );
    }
}
