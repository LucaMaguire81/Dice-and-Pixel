<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US32CampaignEditTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests cannot access the edit campaign form (R303).
     */
    public function test_guest_is_redirected_from_edit_campaign_form(): void
    {
        $response = $this->get('/campaigns/1/edit');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Non-owner cannot view or submit the edit campaign form.
     */
    public function test_non_owner_cannot_edit_campaign(): void
    {
        $nonOwner = User::findOrFail(3);

        $getResponse = $this->actingAs($nonOwner)->get('/campaigns/1/edit');
        $getResponse->assertStatus(403);

        $postResponse = $this->actingAs($nonOwner)->put('/campaigns/1', [
            'title' => 'Hijacked Title',
            'description' => 'Should be forbidden.',
            'category_id' => 1,
        ]);
        $postResponse->assertStatus(403);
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

    /**
     * Campaign creator can see their campaigns in My Campaigns (R307) and update details (R303, R304, R203).
     */
    public function test_owner_can_view_my_campaigns_and_update_campaign_details(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);
        $newCategory = Category::where('id', '!=', $campaign->category_id)->firstOrFail();

        $listResponse = $this->actingAs($owner)->get("/users/{$owner->id}/campaigns");
        $listResponse->assertStatus(200);
        $listResponse->assertSee($campaign->title);

        $formResponse = $this->actingAs($owner)->get("/campaigns/{$campaign->id}/edit");
        $formResponse->assertStatus(200);
        $formResponse->assertSee('Edit Campaign');

        $updateResponse = $this->actingAs($owner)->put("/campaigns/{$campaign->id}", [
            'title' => 'Neon Depths: Director Cut',
            'description' => 'Updated campaign description with expanded pixel levels.',
            'category_id' => $newCategory->id,
            'goal' => $campaign->goal,
            'deadline' => $campaign->deadline->format('Y-m-d\TH:i'),
        ]);

        $updateResponse->assertStatus(302);
        $updateResponse->assertRedirect("/campaigns/{$campaign->id}");

        $showResponse = $this->actingAs($owner)->get("/campaigns/{$campaign->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Neon Depths: Director Cut');

        $this->assertDatabaseHas('campaign', [
            'id' => $campaign->id,
            'title' => 'Neon Depths: Director Cut',
            'description' => 'Updated campaign description with expanded pixel levels.',
            'category_id' => $newCategory->id,
        ]);
    }

    /**
     * Creator can update goal and deadline when no contributions exist.
     */
    public function test_owner_can_update_goal_and_deadline_when_no_contributions_exist(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Editable Prototype',
            'description' => 'Initial description before any contributions.',
            'goal' => 3000.00,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $newDeadline = now()->addDays(45)->format('Y-m-d\TH:i');

        $response = $this->actingAs($owner)->put("/campaigns/{$campaign->id}", [
            'title' => 'Editable Prototype v2',
            'description' => 'Updated description and funding target.',
            'category_id' => $category->id,
            'goal' => 7500.00,
            'deadline' => $newDeadline,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");

        $this->assertDatabaseHas('campaign', [
            'id' => $campaign->id,
            'title' => 'Editable Prototype v2',
            'goal' => '7500.00',
        ]);
    }

    /**
     * Creator cannot change goal or deadline after the first contribution.
     */
    public function test_owner_cannot_change_goal_or_deadline_after_first_contribution(): void
    {
        $campaign = Campaign::findOrFail(1);
        $owner = User::findOrFail($campaign->user_id);

        $response = $this->actingAs($owner)->put("/campaigns/{$campaign->id}", [
            'title' => $campaign->title,
            'description' => $campaign->description,
            'category_id' => $campaign->category_id,
            'goal' => 99999.00,
            'deadline' => $campaign->deadline->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHasErrors(['goal']);

        $this->assertDatabaseHas('campaign', [
            'id' => $campaign->id,
            'goal' => '20000.00',
        ]);
    }

    /**
     * Creator cannot view or submit the edit form for a suspended campaign.
     */
    public function test_owner_cannot_edit_suspended_campaign(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $suspended = Campaign::create([
            'title' => 'Suspended Campaign',
            'description' => 'Moderated and suspended.',
            'goal' => 5000.00,
            'deadline' => now()->addDays(20),
            'status' => 'suspended',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get("/campaigns/{$suspended->id}/edit")
            ->assertRedirect("/campaigns/{$suspended->id}")
            ->assertSessionHasErrors(['status']);

        $this->actingAs($owner)
            ->put("/campaigns/{$suspended->id}", [
                'title' => 'Attempted Edit',
                'description' => 'Should not succeed.',
                'category_id' => $category->id,
                'goal' => 6000.00,
                'deadline' => now()->addDays(25)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect("/campaigns/{$suspended->id}")
            ->assertSessionHasErrors(['status']);
    }

    /**
     * Campaign editing rejects excessively long title/description, excessive goal, and distant deadline.
     */
    public function test_owner_cannot_exceed_campaign_edit_limits(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Limit Check Campaign',
            'description' => 'Valid initial description.',
            'goal' => 3000.00,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->put("/campaigns/{$campaign->id}", [
            'title' => str_repeat('a', Campaign::MAX_TITLE_LENGTH + 1),
            'description' => str_repeat('b', Campaign::MAX_DESCRIPTION_LENGTH + 1),
            'category_id' => $category->id,
            'goal' => Campaign::MAX_GOAL + 1,
            'deadline' => now()->addYears(Campaign::MAX_DEADLINE_YEARS)->addDay()->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'goal', 'deadline']);
    }
}
