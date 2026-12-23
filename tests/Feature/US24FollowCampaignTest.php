<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US24FollowCampaignTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R404 / R405 (USR): guests are redirected to login before following or unfollowing.
     */
    public function test_guest_is_redirected_from_follow_and_unfollow(): void
    {
        $this->post('/campaigns/3/follow')->assertRedirect('/login');
        $this->post('/campaigns/3/unfollow')->assertRedirect('/login');

        $this->assertDatabaseMissing('follow', [
            'user_id' => 4,
            'campaign_id' => 3,
        ]);
    }

    /**
     * R404 (USR): an authenticated user can follow a campaign.
     */
    public function test_authenticated_user_can_follow_a_campaign(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->post('/campaigns/3/follow');

        $response->assertRedirect('/campaigns/3');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('follow', [
            'user_id' => $backer->id,
            'campaign_id' => 3,
        ]);

        $this->actingAs($backer)
            ->get('/campaigns/3')
            ->assertOk()
            ->assertSee('Unfollow campaign');
    }

    /**
     * R404 (USR): following the same campaign twice is rejected and keeps one row.
     */
    public function test_following_the_same_campaign_twice_is_rejected(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)->post('/campaigns/3/follow');

        $response = $this->actingAs($backer)->post('/campaigns/3/follow');

        $response->assertRedirect('/campaigns/3');
        $response->assertSessionHasErrors('follow');

        $this->assertSame(1, DB::table('follow')
            ->where('user_id', $backer->id)
            ->where('campaign_id', 3)
            ->count());
    }

    /**
     * R405 (USR): an authenticated user can unfollow a campaign.
     */
    public function test_authenticated_user_can_unfollow_a_campaign(): void
    {
        $backer = User::findOrFail(4);

        // The richer demo seed has the backer following campaign 2.
        $this->assertDatabaseHas('follow', [
            'user_id' => $backer->id,
            'campaign_id' => 2,
        ]);

        $response = $this->actingAs($backer)->post('/campaigns/2/unfollow');

        $response->assertRedirect('/campaigns/2');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('follow', [
            'user_id' => $backer->id,
            'campaign_id' => 2,
        ]);
    }

    /**
     * R405 (USR): unfollowing a campaign that is not followed returns an error.
     */
    public function test_unfollowing_a_campaign_that_is_not_followed_returns_an_error(): void
    {
        $backer = User::findOrFail(4);

        $this->assertDatabaseMissing('follow', [
            'user_id' => $backer->id,
            'campaign_id' => 3,
        ]);

        $response = $this->actingAs($backer)->post('/campaigns/3/unfollow');

        $response->assertRedirect('/campaigns/3');
        $response->assertSessionHasErrors('follow');

        $this->assertSame(0, DB::table('follow')
            ->where('user_id', $backer->id)
            ->where('campaign_id', 3)
            ->count());
    }

    /**
     * US24 / R407: a newly followed campaign appears on the US28 following page.
     */
    public function test_followed_campaign_appears_on_the_following_page(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->get("/users/{$backer->id}/following")
            ->assertOk()
            ->assertDontSee('Starfall Tactics');

        $this->actingAs($backer)->post('/campaigns/3/follow');

        $this->actingAs($backer)
            ->get("/users/{$backer->id}/following")
            ->assertOk()
            ->assertSee('Starfall Tactics');
    }

    /**
     * R404 / R405 (USR): suspended accounts cannot follow or unfollow.
     */
    public function test_suspended_user_cannot_follow_or_unfollow(): void
    {
        $suspended = User::findOrFail(11);

        $this->actingAs($suspended)
            ->post('/campaigns/3/follow')
            ->assertForbidden();

        $this->actingAs($suspended)
            ->post('/campaigns/3/unfollow')
            ->assertForbidden();

        $this->assertDatabaseMissing('follow', [
            'user_id' => $suspended->id,
            'campaign_id' => 3,
        ]);
    }

    /**
     * R404 / R405 (USR): AJAX requests receive JSON state instead of a redirect.
     */
    public function test_follow_and_unfollow_return_json_for_ajax_requests(): void
    {
        $backer = User::findOrFail(4);

        $follow = $this->actingAs($backer)->postJson('/campaigns/3/follow');

        $follow->assertCreated()
            ->assertJson(['following' => true])
            ->assertJsonStructure(['following', 'followers', 'message']);

        $this->assertIsInt($follow->json('followers'));

        $unfollow = $this->actingAs($backer)->postJson('/campaigns/3/unfollow');

        $unfollow->assertOk()
            ->assertJson(['following' => false])
            ->assertJsonStructure(['following', 'followers', 'message']);

        $this->assertIsInt($unfollow->json('followers'));
    }
}
