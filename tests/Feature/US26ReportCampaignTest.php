<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US26ReportCampaignTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests must sign in before submitting a campaign report.
     */
    public function test_guest_is_redirected_when_reporting_a_campaign(): void
    {
        $response = $this->post('/campaigns/1/reports', [
            'reason' => 'This campaign is misleading backers about delivery.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * An active authenticated user can report another user's public campaign
     * and active administrators receive a report notification.
     */
    public function test_authenticated_user_can_report_public_campaign_and_notify_admins(): void
    {
        $campaign = Campaign::findOrFail(1);
        $reporter = User::findOrFail(4);
        $reason = 'The campaign description copies assets from another game without credit.';

        $response = $this->actingAs($reporter)->post("/campaigns/{$campaign->id}/reports", [
            'reason' => $reason,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('report', [
            'campaign_id' => $campaign->id,
            'user_id' => $reporter->id,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notification', [
            'type' => 'report',
            'user_id' => 1,
            'campaign_id' => $campaign->id,
        ]);
    }

    /**
     * Campaign creators cannot report their own campaigns and do not see the report form.
     */
    public function test_creator_cannot_report_own_campaign(): void
    {
        $campaign = Campaign::findOrFail(1);
        $creator = User::findOrFail($campaign->user_id);

        $page = $this->actingAs($creator)->get("/campaigns/{$campaign->id}");
        $page->assertOk();
        $page->assertDontSee('id="report-campaign-form"', false);

        $response = $this->actingAs($creator)->post("/campaigns/{$campaign->id}/reports", [
            'reason' => 'Testing self report should be forbidden.',
        ]);

        $response->assertForbidden();
    }

    /**
     * Suspended users cannot submit reports.
     */
    public function test_suspended_user_cannot_report_campaign(): void
    {
        $campaign = Campaign::findOrFail(1);
        $suspendedUser = User::where('status', 'suspended')->firstOrFail();

        $response = $this->actingAs($suspendedUser)->post("/campaigns/{$campaign->id}/reports", [
            'reason' => 'Suspended account attempting to submit a report.',
        ]);

        $response->assertForbidden();
    }

    /**
     * Archived and suspended campaigns cannot be reported by users.
     */
    public function test_archived_or_suspended_campaign_cannot_be_reported(): void
    {
        $reporter = User::findOrFail(4);
        $archived = Campaign::where('status', 'archived')->firstOrFail();
        $suspended = Campaign::where('status', 'suspended')->firstOrFail();

        $this->actingAs($reporter)
            ->post("/campaigns/{$archived->id}/reports", [
                'reason' => 'Attempting to report an archived campaign.',
            ])
            ->assertForbidden();

        $this->actingAs($reporter)
            ->post("/campaigns/{$suspended->id}/reports", [
                'reason' => 'Attempting to report a suspended campaign.',
            ])
            ->assertForbidden();
    }

    /**
     * Validation rejects empty, too-short and too-long report reasons.
     */
    public function test_report_validation_rejects_invalid_reason_bounds(): void
    {
        $campaign = Campaign::findOrFail(1);
        $reporter = User::findOrFail(4);

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", ['reason' => ''])
            ->assertStatus(302)
            ->assertRedirect("/campaigns/{$campaign->id}")
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", ['reason' => 'Too short'])
            ->assertStatus(302)
            ->assertRedirect("/campaigns/{$campaign->id}")
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", [
                'reason' => str_repeat('a', Report::MAX_REASON_LENGTH + 1),
            ])
            ->assertStatus(302)
            ->assertRedirect("/campaigns/{$campaign->id}")
            ->assertSessionHasErrors('reason');
    }

    /**
     * A user cannot submit a second pending report for the same campaign,
     * but can report again once the previous report is reviewed or dismissed.
     */
    public function test_duplicate_pending_report_is_blocked_until_resolved(): void
    {
        $campaign = Campaign::findOrFail(1);
        $reporter = User::findOrFail(4);

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", [
                'reason' => 'First pending report explaining the policy issue.',
            ])
            ->assertStatus(302)
            ->assertSessionHasNoErrors();

        $page = $this->actingAs($reporter)->get("/campaigns/{$campaign->id}");
        $page->assertOk();
        $page->assertSee('You have already reported this campaign.');
        $page->assertDontSee('id="report-campaign-form"', false);

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", [
                'reason' => 'Second pending report while the first is still open.',
            ])
            ->assertStatus(302)
            ->assertRedirect("/campaigns/{$campaign->id}")
            ->assertSessionHasErrors('report');

        DB::table('report')
            ->where('campaign_id', $campaign->id)
            ->where('user_id', $reporter->id)
            ->update(['status' => 'dismissed']);

        $this->actingAs($reporter)
            ->post("/campaigns/{$campaign->id}/reports", [
                'reason' => 'New report after the earlier one was dismissed.',
            ])
            ->assertStatus(302)
            ->assertSessionHasNoErrors();
    }

    /**
     * JSON requests return 201 on creation and 422 on validation or duplicate errors.
     */
    public function test_json_report_submission_handles_success_and_errors(): void
    {
        $campaign = Campaign::findOrFail(1);
        $reporter = User::findOrFail(4);

        $this->actingAs($reporter)
            ->postJson("/campaigns/{$campaign->id}/reports", ['reason' => 'short'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($reporter)
            ->postJson("/campaigns/{$campaign->id}/reports", [
                'reason' => 'JSON report submission with sufficient explanation.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('report.status', 'pending')
            ->assertJsonPath('report.campaign_id', $campaign->id);

        $this->actingAs($reporter)
            ->postJson("/campaigns/{$campaign->id}/reports", [
                'reason' => 'Duplicate JSON report while still pending.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('report');
    }
}
