<?php

namespace Tests\Feature;

use App\Mail\ScheduledCampaignMail;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuditCampaignEmailsTest extends TestCase
{
    use DatabaseTransactions;

    private function closure(): int
    {
        return DB::table('campaign_closure')->insertGetId([
            'campaign_id' => 1,
            'owner_id' => 2,
            'status' => 'unsuccessful',
            'raised' => 850,
            'goal' => 20000,
            'deadline' => now()->subDay(),
        ]);
    }

    public function test_owner_closure_email_is_queued_and_sent_once(): void
    {
        Mail::fake();
        $id = $this->closure();

        for ($i = 0; $i < 2; $i++) {
            $this->artisan('campaigns:queue-closure-emails')->assertExitCode(0);
            $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        }

        Mail::assertSent(ScheduledCampaignMail::class, 1);
        Mail::assertSent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(2)->email)
            && $mail->campaigns[0]['raised'] === 850.0
            && $mail->campaigns[0]['status'] === 'unsuccessful');
        $this->assertNotNull(DB::table('campaign_email_delivery')->where('closure_id', $id)->value('sent_at'));
    }

    public function test_digest_groups_followed_campaigns_and_respects_preference_and_visibility(): void
    {
        Mail::fake();
        $period = now(Campaign::DEADLINE_TIMEZONE)->startOfMonth()->subMonth();

        foreach ([1, 2, 14] as $campaign) {
            DB::table('campaign_update')->insert([
                'campaign_id' => $campaign,
                'title' => 'Monthly update',
                'content' => 'Monthly news',
                'date' => $period->copy()->addDay()->utc(),
            ]);
            DB::table('follow')->updateOrInsert(['campaign_id' => $campaign, 'user_id' => 4], ['followed_at' => $period->copy()->utc()]);
        }

        DB::table('users')->where('id', 5)->update(['monthly_digest_enabled' => false]);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->assertSame(1, DB::table('campaign_email_delivery')->where('recipient_id', 4)
            ->where('period_start', $period->toDateString())->count());
        $this->assertFalse(DB::table('campaign_email_delivery')->where('recipient_id', 5)->exists());

        // Revoke access to two entries after the digest is queued.
        DB::table('follow')->where('user_id', 4)->where('campaign_id', 2)->delete();
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::table('campaign')->where('id', 14)->update(['status' => 'archived']);

        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        $messages = Mail::sent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(4)->email));
        $this->assertCount(1, $messages);
        $titles = array_column($messages->first()->campaigns, 'title');
        $this->assertContains('Neon Depths', $titles);
        $this->assertNotContains('Mythic Forge', $titles);
        $this->assertNotContains('Pixel Arena', $titles);
        $this->assertStringContainsString('Manage or disable monthly summaries', $messages->first()->render());
    }

    public function test_digest_schedule_allows_only_the_first_three_lisbon_mornings(): void
    {
        $event = collect(\Illuminate\Support\Facades\Schedule::events())->first(
            fn ($event) => str_contains($event->command, 'campaigns:queue-monthly-digests')
        );
        $this->assertNotNull($event);
        foreach (['01' => '09', '07' => '08'] as $month => $utcHour) {
            foreach ([1, 2, 3, 4, 20] as $day) {
                $this->travelTo(\Carbon\Carbon::create(2027, $month, $day, $utcHour, 0, 0, 'UTC'));
                $this->assertSame($day <= 3, $event->isDue(app()));
                $this->travel(1)->minute();
                $this->assertFalse($event->isDue(app()));
            }
        }
    }

    public function test_first_january_digest_covers_december_and_skips_inactive_accounts(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2027-01-01 09:00:00', Campaign::DEADLINE_TIMEZONE));
        Mail::fake();
        DB::table('campaign_update')->insert([
            'campaign_id' => 1,
            'title' => 'December news',
            'content' => 'December content',
            'date' => '2026-12-15 12:00:00',
        ]);
        DB::table('follow')->updateOrInsert(['campaign_id' => 1, 'user_id' => 4], ['followed_at' => '2026-12-01']);
        DB::table('follow')->updateOrInsert(['campaign_id' => 1, 'user_id' => 5], ['followed_at' => '2026-12-01']);
        DB::table('users')->where('id', 5)->update(['status' => 'suspended']);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->assertDatabaseHas('campaign_email_delivery', ['recipient_id' => 4, 'period_start' => '2026-12-01']);
        $this->assertDatabaseMissing('campaign_email_delivery', ['recipient_id' => 5, 'period_start' => '2026-12-01']);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        Mail::assertSent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(4)->email)
            && str_contains($mail->headline, 'December 2026'));
        $this->travelBack();
    }

    public function test_month_end_result_and_owner_email_use_the_last_lisbon_support_day(): void
    {
        Mail::fake();
        $this->travelTo(\Carbon\Carbon::parse('2027-07-01 09:00:00', Campaign::DEADLINE_TIMEZONE));
        $closure = $this->closure();
        DB::table('campaign_closure')->where('id', $closure)->update([
            'deadline' => Campaign::deadlineForDay('2027-06-30'),
            'closed_at' => now(),
        ]);
        DB::table('follow')->updateOrInsert(['campaign_id' => 1, 'user_id' => 4], ['followed_at' => '2027-06-15']);
        $this->artisan('campaigns:queue-closure-emails')->assertExitCode(0);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);

        Mail::assertSent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(2)->email)
            && str_contains($mail->render(), '2027-06-30 (until midnight, Lisbon)'));
        Mail::assertSent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(4)->email)
            && str_contains($mail->headline, 'June 2027')
            && str_contains($mail->render(), 'Campaign closed this month · Unsuccessful'));

        $this->travelTo(\Carbon\Carbon::parse('2027-08-01 09:00:00', Campaign::DEADLINE_TIMEZONE));
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->assertDatabaseMissing('campaign_email_delivery', ['recipient_id' => 4, 'period_start' => '2027-07-01']);
    }

    public function test_only_activity_during_the_follow_is_summarised_including_non_monetary_support(): void
    {
        Mail::fake();
        $this->travelTo(\Carbon\Carbon::parse('2027-07-01 09:00:00', Campaign::DEADLINE_TIMEZONE));
        DB::table('follow')->where('user_id', 4)->delete();
        DB::table('follow')->insert(['campaign_id' => 1, 'user_id' => 4, 'followed_at' => '2027-06-15']);
        DB::table('campaign_update')->insert([
            'campaign_id' => 1, 'date' => '2027-06-12', 'title' => 'Earlier', 'content' => 'Before following',
        ]);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->assertDatabaseMissing('campaign_email_delivery', ['recipient_id' => 4]);
        $id = DB::table('contribution')->insertGetId([
            'campaign_id' => 1, 'user_id' => 5, 'date' => '2027-06-16', 'is_valid' => true,
        ]);
        DB::table('non_monetary_contribution')->insert(['id' => $id, 'type' => 'like']);
        $this->artisan('campaigns:queue-monthly-digests')->assertExitCode(0);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        Mail::assertSent(ScheduledCampaignMail::class, fn ($mail) => $mail->hasTo(User::findOrFail(4)->email)
            && $mail->campaigns[0]['updates'] === 0
            && str_contains($mail->render(), '1 non-monetary contribution'));
    }

    public function test_pending_digest_is_cancelled_after_opt_out(): void
    {
        Mail::fake();
        $period = now(Campaign::DEADLINE_TIMEZONE)->startOfMonth()->subMonth()->toDateString();
        DB::table('campaign_email_delivery')->insert([
            'recipient_id' => 4,
            'period_start' => $period,
            'available_at' => now()->subMinute(),
        ]);
        DB::table('users')->where('id', 4)->update(['monthly_digest_enabled' => false]);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        Mail::assertNothingSent();
        $this->assertNotNull(DB::table('campaign_email_delivery')->where('recipient_id', 4)->value('cancelled_at'));
    }

    public function test_worker_recovers_stale_claim_and_stops_after_five_attempts(): void
    {
        $closure = $this->closure();
        $this->artisan('campaigns:queue-closure-emails')->assertExitCode(0);
        $delivery = DB::table('campaign_email_delivery')->where('closure_id', $closure);
        $delivery->update(['claimed_at' => now()->subMinutes(16), 'attempts' => 4]);

        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        $this->travel(1)->hour();
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        $this->assertSame(5, $delivery->value('attempts'));
        $this->assertNotNull($delivery->value('failed_at'));
        $this->assertNull($delivery->value('sent_at'));
        $this->assertSame(1, DB::table('campaign_closure')->where('id', $closure)->count());
    }

    public function test_failed_email_can_retry_and_opted_out_user_cannot_be_changed_by_another_user(): void
    {
        $id = $this->closure();
        $manager = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->artisan('campaigns:queue-closure-emails')->assertExitCode(0);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        $delivery = DB::table('campaign_email_delivery')->where('closure_id', $id)->first();
        $this->assertSame(1, $delivery->attempts);
        $this->assertNull($delivery->sent_at);
        $this->assertNull($delivery->claimed_at);

        Mail::swap($manager);
        Mail::fake();
        DB::table('campaign_email_delivery')->where('id', $delivery->id)->update(['available_at' => now()->subMinute()]);
        $this->artisan('campaigns:deliver-emails')->assertExitCode(0);
        Mail::assertSent(ScheduledCampaignMail::class, 1);

        $this->actingAs(User::findOrFail(4))->put(route('users.following.digest', 5), [
            'monthly_digest_enabled' => '0',
        ])->assertForbidden();
        $this->put(route('users.following.digest', 4), ['monthly_digest_enabled' => '0'])
            ->assertRedirect(route('users.following', 4));
        $this->assertFalse(User::findOrFail(4)->monthly_digest_enabled);
    }
}
