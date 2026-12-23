<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditCampaignDeadlineTest extends TestCase
{
    use DatabaseTransactions;

    public function test_calendar_day_uses_lisbon_midnight_in_both_seasons(): void
    {
        $this->assertSame('2027-03-28 23:00:00', Campaign::deadlineForDay('2027-03-28')->toDateTimeString());
        $this->assertSame('2027-11-01 00:00:00', Campaign::deadlineForDay('2027-10-31')->toDateTimeString());

        $day = now(Campaign::DEADLINE_TIMEZONE)->addDays(3)->toDateString();
        $this->actingAs(User::findOrFail(2))->post('/campaigns', [
            'title' => 'Midnight example',
            'description' => 'Calendar deadline',
            'category_id' => 1,
            'goal' => 100,
            'deadline' => $day,
            'pay_opening_fee' => '1',
        ])->assertSessionHasNoErrors();

        $campaign = Campaign::where('title', 'Midnight example')->firstOrFail();
        $this->assertSame($day, $campaign->lastSupportDate());
        $this->assertTrue($campaign->deadline->equalTo(Campaign::deadlineForDay($day)));
    }

    public function test_creation_rejects_dates_with_offsets_and_invalid_calendar_days(): void
    {
        $this->actingAs(User::findOrFail(2));
        $year = now()->addYear()->year;
        foreach (["$year-02-30", "$year-01-01T23:00-03:00", 'tomorrow', ['invalid']] as $date) {
            $this->post('/campaigns', [
                'title' => 'Bad date', 'description' => 'Invalid deadline', 'goal' => 100,
                'category_id' => 1, 'deadline' => $date, 'pay_opening_fee' => '1',
            ])->assertSessionHasErrors('deadline');
        }
    }

    public function test_finished_campaign_without_backers_keeps_its_original_goal_and_deadline(): void
    {
        $campaign = Campaign::create([
            'title' => 'No backers', 'description' => 'Original', 'goal' => 100,
            'category_id' => 1, 'user_id' => 2, 'deadline' => now()->addDay(),
            'status' => 'active', 'is_opening_fee_paid' => true,
        ]);
        $this->travel(2)->days();
        $url = '/campaigns/'.$campaign->id;
        $data = ['title' => 'No backers', 'description' => 'Final notes', 'category_id' => 1];
        $this->actingAs(User::findOrFail(2))->get($url.'/edit')
            ->assertOk()->assertSee('This campaign has ended.')->assertSee('readonly', false);
        $this->put($url, $data + ['goal' => 50])->assertSessionHasErrors('goal');
        $this->put($url, $data + ['deadline' => now()->addWeek()->toDateString()])->assertSessionHasErrors('deadline');
        $this->put($url, $data + ['deadline' => $campaign->lastSupportDate(), 'goal' => 100])->assertSessionHasNoErrors();
        $this->assertSame('Final notes', $campaign->fresh()->description);
        $this->assertTrue($campaign->fresh()->deadline->equalTo($campaign->deadline->copy()->startOfSecond()));
    }

    public function test_closure_at_exact_deadline_records_outcomes_once_and_ignores_official_campaign(): void
    {
        $funded = Campaign::create([
            'title' => 'Funded deadline example',
            'description' => 'Campaign funded exactly to its goal.',
            'goal' => 100,
            'deadline' => now()->addDay(),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
            'created_at' => now()->subDay(),
        ]);
        $contribution = DB::table('contribution')->insertGetId([
            'campaign_id' => $funded->id,
            'user_id' => 4,
            'is_valid' => true,
        ]);
        DB::table('monetary_contribution')->insert([
            'id' => $contribution,
            'amount' => 100,
            'stripe_transaction_id' => 'test-audit-deadline',
        ]);
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::statement('ALTER TABLE campaign DISABLE TRIGGER campaign_deadline_guard');
        // Fixture campaigns have contributions, so bypass the edit guard only for this setup.
        DB::statement('ALTER TABLE campaign DISABLE TRIGGER campaign_edit_guard');
        DB::statement("UPDATE campaign SET created_at = LEAST(created_at, now() - interval '1 day'), deadline = now() WHERE id IN (1, 2, 17, ?)", [$funded->id]);
        DB::statement('ALTER TABLE campaign ENABLE TRIGGER campaign_edit_guard');
        DB::statement('ALTER TABLE campaign ENABLE TRIGGER campaign_deadline_guard');

        $this->artisan('campaigns:close-due')->assertExitCode(0);
        $this->assertSame('successful', $funded->fresh()->status);
        $this->assertSame('unsuccessful', Campaign::findOrFail(1)->status);
        $this->assertSame('unsuccessful', Campaign::findOrFail(2)->status);
        $this->assertSame('active', Campaign::findOrFail(17)->status);
        $this->assertTrue(Campaign::findOrFail(17)->canAcceptContributions());
        $this->assertDatabaseHas('campaign_closure', ['campaign_id' => 1, 'status' => 'unsuccessful', 'raised' => 850]);
        $this->assertDatabaseHas('campaign_closure', ['campaign_id' => 2, 'status' => 'unsuccessful']);

        $this->artisan('campaigns:close-due')->assertExitCode(0);
        $this->assertSame(3, DB::table('campaign_closure')->whereIn('campaign_id', [1, 2, $funded->id])->count());
    }

    public function test_admin_cannot_reactivate_an_expired_paid_campaign(): void
    {
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::statement('ALTER TABLE campaign DISABLE TRIGGER campaign_deadline_guard');
        DB::statement('ALTER TABLE campaign DISABLE TRIGGER campaign_edit_guard');
        DB::statement("UPDATE campaign SET status = 'archived', deadline = now() - interval '1 minute' WHERE id = 1");
        DB::statement('ALTER TABLE campaign ENABLE TRIGGER campaign_edit_guard');
        DB::statement('ALTER TABLE campaign ENABLE TRIGGER campaign_deadline_guard');

        $this->actingAs(User::findOrFail(1))->put(route('admin.campaigns.status', 1), ['status' => 'active'])
            ->assertSessionHasErrors('status');

        $this->assertSame('archived', Campaign::findOrFail(1)->status);
    }

    public function test_expired_unpaid_draft_cannot_be_activated(): void
    {
        $owner = User::findOrFail(2);
        $draft = Campaign::create([
            'title' => 'Expired draft',
            'description' => 'Draft',
            'goal' => 100,
            'deadline' => now()->addDay(),
            'status' => 'archived',
            'is_opening_fee_paid' => false,
            'category_id' => 1,
            'user_id' => $owner->id,
        ]);

        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::statement('ALTER TABLE campaign DISABLE TRIGGER campaign_deadline_guard');
        DB::statement("UPDATE campaign SET created_at = now() - interval '2 days', deadline = now() - interval '1 day' WHERE id = ?", [$draft->id]);
        DB::statement('ALTER TABLE campaign ENABLE TRIGGER campaign_deadline_guard');

        $this->actingAs($owner)->post(route('campaigns.openingFee.pay', $draft->id), [
            'confirm_opening_fee' => '1',
        ])->assertSessionHasErrors('deadline');

        $this->assertSame('archived', $draft->fresh()->status);
        $this->assertFalse($draft->fresh()->is_opening_fee_paid);
        $this->get(route('campaigns.openingFee.show', $draft->id))
            ->assertSee('Edit campaign deadline')
            ->assertDontSee('Pay Opening Fee & Publish Campaign');

    }
}
