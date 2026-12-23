<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US42ReviewInappropriateContentTest extends TestCase
{
    private const REPORT_REASON = 'The campaign page has misleading information.';

    protected function setUp(): void
    {
        parent::setUp();

        // Reset sample data instead of DatabaseTransactions because the controller
        // sets the READ COMMITTED isolation level for its own transaction.
        DB::unprepared(file_get_contents(base_path('sql/a6_populate.sql')));
    }

    /**
     * R505: guests are redirected to login.
     */
    public function test_guest_is_redirected_from_admin_reports(): void
    {
        $response = $this->get('/admin/reports');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * R505 / ADM: non-administrators receive 403.
     */
    public function test_non_admin_cannot_view_reports(): void
    {
        $nonAdmin = User::findOrFail(2);

        $response = $this->actingAs($nonAdmin)->get('/admin/reports');

        $response->assertStatus(403);
    }

    /**
     * R505: an administrator sees the report list and the status filter works.
     */
    public function test_admin_sees_reports_and_can_filter_by_status(): void
    {
        $admin = User::findOrFail(1);

        $listResponse = $this->actingAs($admin)->get('/admin/reports');
        $listResponse->assertStatus(200);
        $listResponse->assertSee(self::REPORT_REASON);
        $listResponse->assertSee('Mythic Forge');
        $listResponse->assertSee('Google User');
        $listResponse->assertSee('Pending');

        // Pending filter shows the report.
        $this->actingAs($admin)
            ->get('/admin/reports?status=pending')
            ->assertStatus(200)
            ->assertSee(self::REPORT_REASON);

        // No reviewed reports yet.
        $this->actingAs($admin)
            ->get('/admin/reports?status=reviewed')
            ->assertStatus(200)
            ->assertDontSee(self::REPORT_REASON);

        DB::table('report')->where('id', 1)->update(['status' => 'reviewed']);

        // Reviewed filter now shows it, while the pending filter hides it.
        $this->actingAs($admin)
            ->get('/admin/reports?status=reviewed')
            ->assertStatus(200)
            ->assertSee(self::REPORT_REASON);

        $this->actingAs($admin)
            ->get('/admin/reports?status=pending')
            ->assertStatus(200)
            ->assertDontSee(self::REPORT_REASON);
    }

    /**
     * R505 / R506: non-administrators are rejected for every report id, so they
     * cannot tell an existing report from a missing one.
     */
    public function test_non_admin_cannot_review_existing_or_missing_reports(): void
    {
        $nonAdmin = User::findOrFail(2);

        $this->actingAs($nonAdmin)
            ->post('/admin/reports/1', ['status' => 'dismissed'])
            ->assertStatus(403);

        $this->actingAs($nonAdmin)
            ->post('/admin/reports/999999', ['status' => 'dismissed'])
            ->assertStatus(403);
    }

    /**
     * R506: an administrator can dismiss a report without touching the campaign.
     */
    public function test_admin_can_dismiss_a_report(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->post('/admin/reports/1', [
            'status' => 'dismissed',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/reports');

        $this->assertDatabaseHas('report', [
            'id' => 1,
            'status' => 'dismissed',
        ]);

        // The reported campaign and its contributions are left untouched.
        $this->assertDatabaseHas('campaign', [
            'id' => 2,
            'status' => 'active',
        ]);
        $this->assertTrue(DB::table('contribution')->where('id', 3)->value('is_valid'));
    }

    /**
     * R506: reviewing with removal suspends the campaign and invalidates
     * its contributions, which remain stored.
     */
    public function test_admin_can_review_and_remove_reported_content(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->post('/admin/reports/1', [
            'status' => 'reviewed',
            'remove_content' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/reports');

        $this->assertDatabaseHas('report', [
            'id' => 1,
            'status' => 'reviewed',
        ]);

        $this->assertDatabaseHas('campaign', [
            'id' => 2,
            'status' => 'suspended',
        ]);

        // Contributions are invalidated but kept.
        $this->assertDatabaseHas('contribution', [
            'id' => 3,
            'campaign_id' => 2,
        ]);
        $this->assertFalse(DB::table('contribution')->where('id', 3)->value('is_valid'));
    }

    /**
     * R506: only reviewed/dismissed are accepted as a review outcome.
     */
    public function test_invalid_review_status_is_rejected(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->post('/admin/reports/1', [
            'status' => 'pending',
        ]);

        $response->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('report', [
            'id' => 1,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('campaign', [
            'id' => 2,
            'status' => 'active',
        ]);
    }
}
