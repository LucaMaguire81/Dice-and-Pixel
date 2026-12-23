<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US34CampaignUpdateTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests are redirected to login when attempting to post a campaign update (R306).
     */
    public function test_guest_is_redirected_when_posting_campaign_update(): void
    {
        $response = $this->post('/campaigns/1/updates', [
            'title' => 'Unauthorized update',
            'content' => 'Should redirect to login.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Non-owner cannot post an update on another creator's campaign.
     */
    public function test_non_owner_cannot_post_campaign_update(): void
    {
        $nonOwner = User::findOrFail(3);

        $response = $this->actingAs($nonOwner)->post('/campaigns/1/updates', [
            'title' => 'Hijacked update',
            'content' => 'Should be forbidden.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Campaign creator can publish an update (R306), notify followers, and see it on campaign details (R203).
     */
    public function test_owner_can_post_campaign_update_and_notify_followers(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);

        $response = $this->actingAs($owner)->post("/campaigns/{$campaign->id}/updates", [
            'title' => 'Alpha Demo Released',
            'content' => 'Backers can now play the first three levels in our alpha build.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");

        $this->assertDatabaseHas('campaign_update', [
            'campaign_id' => $campaign->id,
            'title' => 'Alpha Demo Released',
            'content' => 'Backers can now play the first three levels in our alpha build.',
        ]);

        // Seeded followers (users 4 and 5) receive campaignUpdate notifications
        $this->assertDatabaseHas('notification', [
            'campaign_id' => $campaign->id,
            'user_id' => 4,
            'type' => 'campaignUpdate',
        ]);
        $this->assertDatabaseHas('notification', [
            'campaign_id' => $campaign->id,
            'user_id' => 5,
            'type' => 'campaignUpdate',
        ]);

        $showResponse = $this->actingAs($owner)->get("/campaigns/{$campaign->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Alpha Demo Released');
        $showResponse->assertSee('Backers can now play the first three levels in our alpha build.');
    }

    /**
     * Invalid update payload redirects back to campaign details with validation errors (R306 302Error).
     */
    public function test_invalid_campaign_update_redirects_to_campaign_details_with_errors(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);

        $response = $this->actingAs($owner)->post("/campaigns/{$campaign->id}/updates", [
            'title' => '',
            'content' => '',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasErrors(['title', 'content']);
    }

    /**
     * Post update form is only rendered for the campaign creator, while updates remain public.
     */
    public function test_owner_sees_post_update_form_while_other_users_do_not(): void
    {
        $owner = User::findOrFail(2);
        $nonOwner = User::findOrFail(3);

        $ownerView = $this->actingAs($owner)->get('/campaigns/1');
        $ownerView->assertStatus(200);
        $ownerView->assertSee('Post Campaign Update');
        $ownerView->assertSee('First milestone');

        $nonOwnerView = $this->actingAs($nonOwner)->get('/campaigns/1');
        $nonOwnerView->assertStatus(200);
        $nonOwnerView->assertDontSee('Post Campaign Update');
        $nonOwnerView->assertSee('First milestone');

        $guestView = $this->get('/campaigns/1');
        $guestView->assertStatus(200);
        $guestView->assertDontSee('Post Campaign Update');
        $guestView->assertSee('First milestone');
    }

    /**
     * A user can view their own My Campaigns list but not another user's list (R307 / OWN).
     */
    public function test_creator_can_view_own_campaigns_list_and_cannot_view_others(): void
    {
        $owner = User::findOrFail(2);

        $ownList = $this->actingAs($owner)->get("/users/{$owner->id}/campaigns");
        $ownList->assertStatus(200);
        $ownList->assertSee('Neon Depths');

        $otherList = $this->actingAs($owner)->get('/users/3/campaigns');
        $otherList->assertStatus(403);
    }

    /**
     * Campaign update rejects title or content exceeding maximum lengths.
     */
    public function test_campaign_update_rejects_excessive_title_and_content(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);

        $response = $this->actingAs($owner)->post("/campaigns/{$campaign->id}/updates", [
            'title' => str_repeat('a', CampaignUpdate::MAX_TITLE_LENGTH + 1),
            'content' => str_repeat('b', CampaignUpdate::MAX_CONTENT_LENGTH + 1),
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasErrors(['title', 'content']);
    }
}
