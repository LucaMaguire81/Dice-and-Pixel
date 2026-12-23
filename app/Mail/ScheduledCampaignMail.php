<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ScheduledCampaignMail extends Mailable
{
    public function __construct(
        public string $headline,
        public array $campaigns,
        public ?string $preferencesUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.scheduled-campaign');
    }
}
