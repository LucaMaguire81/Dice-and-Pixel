<?php

namespace Tests\Feature;

use App\Mail\CampaignNotificationMail;
use App\Mail\ResetPasswordMail;
use App\Models\Notification;
use App\Models\User;
use App\Support\NotificationDispatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class US48EmailNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US48: an in-app notification to an active user queues the matching e-mail.
     */
    public function test_dispatching_a_notification_queues_an_email_to_the_user(): void
    {
        Mail::fake();

        $campaign = DB::table('campaign')->find(1);

        NotificationDispatcher::dispatch('contribution', (int) $campaign->user_id, 1);

        Mail::assertQueued(CampaignNotificationMail::class, function (CampaignNotificationMail $mail) {
            $envelope = $mail->envelope();

            return $mail->type === 'contribution'
                && $mail->campaignTitle === 'Neon Depths'
                && str_contains((string) $envelope->subject, 'Neon Depths');
        });
    }

    /**
     * US48: the queued e-mail targets the notification's user address.
     */
    public function test_email_notification_is_addressed_to_the_notified_user(): void
    {
        Mail::fake();

        $creator = User::findOrFail(2);

        NotificationDispatcher::dispatch('comment', $creator->id, 2);

        Mail::assertQueued(CampaignNotificationMail::class, 1);

        Mail::assertQueued(CampaignNotificationMail::class, function (CampaignNotificationMail $mail) use ($creator) {
            return $mail->hasTo($creator->email);
        });
    }

    /**
     * US48: suspended users never receive e-mail notifications.
     */
    public function test_suspended_users_do_not_receive_email_notifications(): void
    {
        Mail::fake();

        DB::table('users')->where('id', 4)->update(['status' => 'suspended']);

        NotificationDispatcher::dispatch('campaignStatus', 4, 4);

        Mail::assertNothingQueued();
    }

    /**
     * US48: the password recovery flow sends the reset e-mail to the address.
     */
    public function test_password_recovery_sends_the_reset_email(): void
    {
        Mail::fake();

        $response = $this->post('/forgot-password', ['email' => 'backer@diceandpixel.pt']);

        $response->assertRedirect();

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) {
            return $mail->hasTo('backer@diceandpixel.pt');
        });
    }

    /**
     * US48: unknown addresses get the same answer and never send an e-mail.
     */
    public function test_password_recovery_for_unknown_email_sends_nothing(): void
    {
        Mail::fake();

        $this->post('/forgot-password', ['email' => 'nobody@diceandpixel.pt'])
            ->assertRedirect();

        Mail::assertNotSent(ResetPasswordMail::class);
    }

    /**
     * US48: the notification row is still stored even when mail is unusable.
     */
    public function test_notification_persists_when_mail_transport_fails(): void
    {
        Mail::fake();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('transport down'));

        NotificationDispatcher::dispatch('contribution', 2, 1);

        $this->assertDatabaseHas('notification', [
            'user_id' => 2,
            'campaign_id' => 1,
            'type' => 'contribution',
        ]);
    }

    /**
     * The e-mail must leave after the transaction commits. Sending it inside the
     * transaction made the production database kill the idle connection, which
     * surfaced as "we could not confirm the result of your payment".
     */
    public function test_notification_email_is_sent_outside_any_extra_transaction(): void
    {
        $levels = [];

        Event::listen(MessageSending::class, function () use (&$levels): void {
            $levels[] = DB::transactionLevel();
        });

        $baseline = DB::transactionLevel();

        $this->actingAs(User::findOrFail(4))
            ->post('/campaigns/2/comments', ['content' => 'Looks great, count me in.'])
            ->assertRedirect();

        $this->assertNotEmpty($levels, 'Expected an e-mail to be sent for the comment notification.');
        $this->assertSame($baseline, max($levels), 'The notification e-mail was sent inside an extra transaction.');
    }
}
