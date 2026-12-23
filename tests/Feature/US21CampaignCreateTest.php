<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US21CampaignCreateTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests cannot access the create campaign form (R301).
     */
    public function test_guest_is_redirected_from_create_campaign_form(): void
    {
        $response = $this->get('/campaigns/create');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Authenticated user can view the create campaign form (R301).
     */
    public function test_authenticated_user_can_view_create_campaign_form(): void
    {
        $user = User::findOrFail(2);

        $response = $this->actingAs($user)->get('/campaigns/create');

        $response->assertStatus(200);
        $response->assertSee('Create Campaign');
    }

    /**
     * Authenticated user can create a campaign, view its details (R203), and see it in My Campaigns (R307).
     */
    public function test_authenticated_user_can_create_campaign_and_see_it_in_my_campaigns(): void
    {
        $user = User::findOrFail(2);
        $category = Category::firstOrFail();
        $deadline = now()->addDays(30)->format('Y-m-d\TH:i');

        $response = $this->actingAs($user)->post('/campaigns', [
            'title' => 'Chrono Dungeon',
            'description' => 'A tactical roguelike RPG with pixel art dungeons.',
            'category_id' => $category->id,
            'goal' => 5000.00,
            'deadline' => $deadline,
            'pay_opening_fee' => '1',
        ]);

        $campaign = Campaign::where('title', 'Chrono Dungeon')->firstOrFail();

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");

        $this->assertDatabaseHas('campaign', [
            'id' => $campaign->id,
            'title' => 'Chrono Dungeon',
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'user_id' => $user->id,
        ]);

        $detailsResponse = $this->actingAs($user)->get("/campaigns/{$campaign->id}");
        $detailsResponse->assertStatus(200);
        $detailsResponse->assertSee('Chrono Dungeon');
        $detailsResponse->assertSee('Paid');

        $listResponse = $this->actingAs($user)->get("/users/{$user->id}/campaigns");
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Chrono Dungeon');
    }

    /**
     * Campaign creation rejects a non-positive goal and a past deadline.
     */
    public function test_create_campaign_rejects_invalid_goal_and_past_deadline(): void
    {
        $user = User::findOrFail(2);
        $category = Category::firstOrFail();

        $response = $this->actingAs($user)->post('/campaigns', [
            'title' => 'Invalid Campaign',
            'description' => 'Should fail validation.',
            'category_id' => $category->id,
            'goal' => 0,
            'deadline' => now()->subDay()->format('Y-m-d\TH:i'),
            'pay_opening_fee' => '1',
        ]);

        $response->assertSessionHasErrors(['goal', 'deadline']);
    }

    /**
     * Campaign creation rejects excessively long title/description, excessive goal, and distant deadline.
     */
    public function test_create_campaign_rejects_excessive_limits(): void
    {
        $user = User::findOrFail(2);
        $category = Category::firstOrFail();

        $response = $this->actingAs($user)->post('/campaigns', [
            'title' => str_repeat('a', Campaign::MAX_TITLE_LENGTH + 1),
            'description' => str_repeat('b', Campaign::MAX_DESCRIPTION_LENGTH + 1),
            'category_id' => $category->id,
            'goal' => Campaign::MAX_GOAL + 1,
            'deadline' => now()->addYears(Campaign::MAX_DEADLINE_YEARS)->addDay()->format('Y-m-d\TH:i'),
            'pay_opening_fee' => '1',
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'goal', 'deadline']);
    }

    /**
     * A user cannot view another user's My Campaigns management list (R307 / OWN).
     */
    public function test_user_cannot_view_another_users_campaigns_list(): void
    {
        $user = User::findOrFail(2);

        $response = $this->actingAs($user)->get('/users/3/campaigns');

        $response->assertStatus(403);
    }
}
