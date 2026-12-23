<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US33CampaignDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset demo data instead of DatabaseTransactions because TRAN02 uses SERIALIZABLE isolation.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));
    }

    /**
     * Guests are redirected to login when attempting to delete a campaign (R305).
     */
    public function test_guest_is_redirected_when_attempting_to_delete_campaign(): void
    {
        $response = $this->delete('/campaigns/1');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Non-owner cannot delete or archive another creator's campaign.
     */
    public function test_non_owner_cannot_delete_or_archive_campaign(): void
    {
        $nonOwner = User::findOrFail(3);

        $response = $this->actingAs($nonOwner)->delete('/campaigns/1');

        $response->assertStatus(403);
    }

    /**
     * Campaign without contributions is permanently deleted with dependent rows via TRAN02.
     */
    public function test_owner_permanently_deletes_campaign_without_contributions(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Temporary Prototype Campaign',
            'description' => 'Campaign without contributions to test hard deletion.',
            'goal' => 4000.00,
            'deadline' => now()->addDays(25),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        // Add a dependent comment row to verify TRAN02 cleans up child tables before deleting
        $commentId = DB::table('comment')->insertGetId([
            'content' => 'Dependent comment to be removed with campaign.',
            'campaign_id' => $campaign->id,
            'user_id' => 4,
        ]);

        $response = $this->actingAs($owner)->delete("/campaigns/{$campaign->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/campaigns');

        $this->assertDatabaseMissing('campaign', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('comment', ['id' => $commentId]);
    }

    /**
     * Campaign with contributions is archived instead of deleted and hidden from public views.
     */
    public function test_owner_archives_campaign_that_has_contributions_and_hides_it_from_public_catalogue(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);
        $otherUser = User::findOrFail(3);

        $response = $this->actingAs($owner)->delete("/campaigns/{$campaign->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/campaigns');

        $this->assertDatabaseHas('campaign', [
            'id' => $campaign->id,
            'status' => 'archived',
        ]);

        // Public catalogue hides archived campaigns
        $catalogueResponse = $this->get('/campaigns');
        $catalogueResponse->assertStatus(200);
        $catalogueResponse->assertDontSee('Neon Depths');

        // Owner still sees archived campaign in My Campaigns (R307)
        $myCampaignsResponse = $this->actingAs($owner)->get("/users/{$owner->id}/campaigns");
        $myCampaignsResponse->assertStatus(200);
        $myCampaignsResponse->assertSee('Neon Depths');
        $myCampaignsResponse->assertSee('Archived');

        // Non-owner cannot view archived campaign details
        $otherDetailsResponse = $this->actingAs($otherUser)->get("/campaigns/{$campaign->id}");
        $otherDetailsResponse->assertStatus(403);
    }

    /**
     * Attempting to delete an already archived campaign redirects to details with error (R305 302Error).
     */
    public function test_deleting_already_archived_campaign_redirects_to_campaign_details_with_error(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $archivedCampaign = Campaign::create([
            'title' => 'Already Archived Campaign',
            'description' => 'Already archived before this request.',
            'goal' => 2500.00,
            'deadline' => now()->addDays(15),
            'status' => 'archived',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->delete("/campaigns/{$archivedCampaign->id}");

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$archivedCampaign->id}");
        $response->assertSessionHasErrors(['status']);
    }

    /**
     * Creator cannot delete or archive a suspended campaign.
     */
    public function test_deleting_suspended_campaign_redirects_to_campaign_details_with_error(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $suspendedCampaign = Campaign::create([
            'title' => 'Suspended Campaign',
            'description' => 'Moderated and suspended.',
            'goal' => 2500.00,
            'deadline' => now()->addDays(15),
            'status' => 'suspended',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->delete("/campaigns/{$suspendedCampaign->id}");

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$suspendedCampaign->id}");
        $response->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('campaign', [
            'id' => $suspendedCampaign->id,
            'status' => 'suspended',
        ]);
    }
}
