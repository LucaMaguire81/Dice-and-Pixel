<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class US41ModerateCampaignsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset the A6 sample data so each moderation test starts from a known state.
        DB::unprepared(file_get_contents(base_path('sql/a6_populate.sql')));
    }

    /**
     * R501: guests are sent to the login page by the auth middleware.
     */
    public function test_guest_is_redirected_from_admin_area(): void
    {
        $this->get('/admin')->assertStatus(302)->assertRedirect('/login');
        $this->get('/admin/campaigns')->assertStatus(302)->assertRedirect('/login');
        $this->put('/admin/campaigns/1/status', ['status' => 'suspended'])
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    /**
     * R501: authenticated non-administrators receive 403.
     */
    public function test_non_admin_cannot_access_admin_area(): void
    {
        $nonAdmin = User::findOrFail(2);

        $this->assertFalse($nonAdmin->isAdmin());

        $this->actingAs($nonAdmin)->get('/admin')->assertStatus(403);
        $this->actingAs($nonAdmin)->get('/admin/campaigns')->assertStatus(403);
        $this->actingAs($nonAdmin)
            ->put('/admin/campaigns/1/status', ['status' => 'suspended'])
            ->assertStatus(403);
    }

    /**
     * R501/R502: the seeded administrator (user 1) can open both admin pages.
     */
    public function test_admin_can_open_dashboard_and_campaign_management(): void
    {
        $admin = User::findOrFail(1);

        $this->assertTrue($admin->isAdmin());

        $dashboard = $this->actingAs($admin)->get('/admin');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Administration');
        $dashboard->assertSee('Pending reports');
        $dashboard->assertSee('Recent campaigns');
        $dashboard->assertSee('Neon Depths');

        $campaigns = $this->actingAs($admin)->get('/admin/campaigns');
        $campaigns->assertStatus(200);
        $campaigns->assertSee('Manage campaigns');
        $campaigns->assertSee('Neon Depths');
        $campaigns->assertSee('Mythic Forge');
    }

    /**
     * R502: the status filter narrows the campaign management list.
     */
    public function test_campaign_status_filter_works(): void
    {
        $admin = User::findOrFail(1);

        $archived = Campaign::create([
            'title' => 'Shelved Quest',
            'description' => 'An archived campaign used by the admin filter test.',
            'goal' => 3000.00,
            'deadline' => now()->addDays(20),
            'status' => 'archived',
            'is_opening_fee_paid' => true,
            'category_id' => Category::firstOrFail()->id,
            'user_id' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/admin/campaigns?status=archived');

        $response->assertStatus(200);
        $response->assertSee('Shelved Quest');
        $response->assertDontSee('Neon Depths');

        $activeResponse = $this->actingAs($admin)->get('/admin/campaigns?status=active');

        $activeResponse->assertStatus(200);
        $activeResponse->assertSee('Neon Depths');
        $activeResponse->assertDontSee('Shelved Quest');
    }

    /**
     * R503: suspending a campaign invalidates its contributions but keeps them.
     */
    public function test_admin_can_suspend_campaign_and_contributions_become_invalid(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->put('/admin/campaigns/1/status', [
            'status' => 'suspended',
            'reason' => 'Misleading funding information.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('campaign', ['id' => 1, 'status' => 'suspended']);

        // Contributions are invalidated but still present.
        $this->assertSame(2, DB::table('contribution')->where('campaign_id', 1)->count());
        $this->assertSame(0, DB::table('contribution')
            ->where('campaign_id', 1)
            ->where('is_valid', true)
            ->count());
    }

    /**
     * R503: approving a suspended campaign makes its contributions valid again.
     *
     * Suspension invalidates the contributions (BR02 trigger) but keeps them; an
     * approved campaign must not stay public reporting 0 raised.
     */
    public function test_admin_can_approve_suspended_campaign_and_contributions_become_valid_again(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)->put('/admin/campaigns/1/status', ['status' => 'suspended'])
            ->assertRedirect('/admin/campaigns');

        $this->assertSame(0, DB::table('contribution')
            ->where('campaign_id', 1)
            ->where('is_valid', true)
            ->count());

        $response = $this->actingAs($admin)->put('/admin/campaigns/1/status', ['status' => 'active']);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('campaign', ['id' => 1, 'status' => 'active']);
        $this->assertSame(2, DB::table('contribution')
            ->where('campaign_id', 1)
            ->where('is_valid', true)
            ->count());
        $this->assertSame(500.0, Campaign::findOrFail(1)->raisedAmount());
    }

    /**
     * R503: a paid campaign can be archived and later approved again.
     */
    public function test_admin_can_archive_and_approve_paid_campaign(): void
    {
        $admin = User::findOrFail(1);

        $archive = $this->actingAs($admin)->put('/admin/campaigns/2/status', [
            'status' => 'archived',
        ]);

        $archive->assertStatus(302);
        $archive->assertRedirect('/admin/campaigns');
        $this->assertDatabaseHas('campaign', ['id' => 2, 'status' => 'archived']);

        $approve = $this->actingAs($admin)->put('/admin/campaigns/2/status', [
            'status' => 'active',
        ]);

        $approve->assertStatus(302);
        $approve->assertRedirect('/admin/campaigns');
        $this->assertDatabaseHas('campaign', ['id' => 2, 'status' => 'active']);
    }

    /**
     * R503: activation is rejected while the opening fee is unpaid.
     */
    public function test_admin_cannot_activate_unpaid_campaign(): void
    {
        $admin = User::findOrFail(1);

        $unpaid = Campaign::create([
            'title' => 'Unpaid Draft',
            'description' => 'Campaign whose opening fee has not been paid.',
            'goal' => 1500.00,
            'deadline' => now()->addDays(30),
            'status' => 'archived',
            'is_opening_fee_paid' => false,
            'category_id' => Category::firstOrFail()->id,
            'user_id' => 2,
        ]);

        $response = $this->actingAs($admin)->put("/admin/campaigns/{$unpaid->id}/status", [
            'status' => 'active',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('campaign', ['id' => $unpaid->id, 'status' => 'archived']);
    }

    /**
     * R504: deleting a campaign without contributions removes it and its dependent rows.
     */
    public function test_admin_deletes_campaign_without_contributions(): void
    {
        $admin = User::findOrFail(1);

        $campaign = Campaign::create([
            'title' => 'Disposable Prototype',
            'description' => 'Campaign without contributions, safe to delete.',
            'goal' => 1000.00,
            'deadline' => now()->addDays(10),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => Category::firstOrFail()->id,
            'user_id' => 3,
        ]);

        $commentId = DB::table('comment')->insertGetId([
            'content' => 'Dependent comment.',
            'campaign_id' => $campaign->id,
            'user_id' => 4,
        ]);

        DB::table('follow')->insert([
            'user_id' => 4,
            'campaign_id' => $campaign->id,
        ]);

        DB::table('report')->insert([
            'reason' => 'Dependent report.',
            'campaign_id' => $campaign->id,
            'user_id' => 5,
        ]);

        DB::table('notification')->insert([
            'type' => 'campaignStatus',
            'user_id' => 4,
            'campaign_id' => $campaign->id,
        ]);

        DB::table('campaign_update')->insert([
            'title' => 'Dependent update',
            'content' => 'Dependent update body.',
            'campaign_id' => $campaign->id,
        ]);

        DB::table('media')->insert([
            'url' => 'https://example.com/disposable.png',
            'type' => 'image',
            'campaign_id' => $campaign->id,
            'user_id' => 3,
        ]);

        $response = $this->actingAs($admin)->delete("/admin/campaigns/{$campaign->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('campaign', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('comment', ['id' => $commentId]);
        $this->assertSame(0, DB::table('follow')->where('campaign_id', $campaign->id)->count());
        $this->assertSame(0, DB::table('report')->where('campaign_id', $campaign->id)->count());
        $this->assertSame(0, DB::table('notification')->where('campaign_id', $campaign->id)->count());
        $this->assertSame(0, DB::table('campaign_update')->where('campaign_id', $campaign->id)->count());
        $this->assertSame(0, DB::table('media')->where('campaign_id', $campaign->id)->count());
    }

    /**
     * R504: deleting a campaign with contributions suspends it instead.
     */
    public function test_admin_deleting_campaign_with_contributions_suspends_it(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->delete('/admin/campaigns/1');

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHas('success', function (string $message): bool {
            return str_contains($message, 'suspended instead of deleted');
        });

        $this->assertDatabaseHas('campaign', ['id' => 1, 'status' => 'suspended']);
        $this->assertSame(2, DB::table('contribution')->where('campaign_id', 1)->count());
        $this->assertSame(0, DB::table('contribution')
            ->where('campaign_id', 1)
            ->where('is_valid', true)
            ->count());

        // The dependent comment is kept because the campaign is not actually deleted.
        $this->assertDatabaseHas('comment', ['campaign_id' => 1]);
    }

    /**
     * R503: moderation rejects reasons exceeding the maximum length.
     */
    public function test_admin_moderation_rejects_excessive_reason_length(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->put('/admin/campaigns/1/status', [
            'status' => 'suspended',
            'reason' => str_repeat('a', AdminController::MAX_MODERATION_REASON_LENGTH + 1),
        ]);

        $response->assertSessionHasErrors(['reason']);
        $this->assertDatabaseHas('campaign', ['id' => 1, 'status' => 'active']);
    }

    /**
     * R503/R504 go through CampaignPolicy, the same way R505/R506 do for
     * reports, so the two moderation modules stay consistent.
     */
    public function test_campaign_moderation_is_authorised_by_the_policy(): void
    {
        $admin = User::findOrFail(1);
        $backer = User::findOrFail(2);
        $campaign = Campaign::findOrFail(1);

        $this->assertTrue(Gate::forUser($admin)->allows('moderate', $campaign));
        $this->assertTrue(Gate::forUser($admin)->allows('adminDelete', $campaign));

        $this->assertFalse(Gate::forUser($backer)->allows('moderate', $campaign));
        $this->assertFalse(Gate::forUser($backer)->allows('adminDelete', $campaign));

        // The creator-owned abilities are untouched, so an administrator does
        // not gain the creator flows that run under the ownership trigger.
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $campaign));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $campaign));
    }

    /**
     * R503: when the write fails the administrator sees only the generic
     * message; the database error text is reported, never displayed.
     */
    public function test_moderation_failure_shows_a_generic_message_only(): void
    {
        Exceptions::fake([RuntimeException::class]);

        Campaign::saving(function (): void {
            throw new RuntimeException('SQLSTATE[XX000]: simulated moderation failure with internal detail');
        });

        $response = $this->actingAs(User::findOrFail(1))
            ->put('/admin/campaigns/1/status', ['status' => 'suspended']);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHasErrors(['status' => 'The campaign could not be moderated. Please try again.']);
        $response->assertSessionMissing('success');

        $error = (string) session('errors')->first('status');
        $this->assertStringNotContainsString('SQLSTATE', $error);
        $this->assertStringNotContainsString('simulated', $error);

        Exceptions::assertReported(RuntimeException::class);
    }

    /**
     * R504: a failing removal follows the same rule, generic message in the
     * session and the real exception reported.
     */
    public function test_removal_failure_shows_a_generic_message_only(): void
    {
        Exceptions::fake([RuntimeException::class]);

        Campaign::saving(function (): void {
            throw new RuntimeException('SQLSTATE[XX000]: simulated removal failure with internal detail');
        });

        $response = $this->actingAs(User::findOrFail(1))->delete('/admin/campaigns/1');

        $response->assertStatus(302);
        $response->assertRedirect('/admin/campaigns');
        $response->assertSessionHasErrors(['campaign' => 'The campaign could not be removed. Please try again.']);
        $response->assertSessionMissing('success');

        $error = (string) session('errors')->first('campaign');
        $this->assertStringNotContainsString('SQLSTATE', $error);
        $this->assertStringNotContainsString('simulated', $error);

        Exceptions::assertReported(RuntimeException::class);
    }
}
