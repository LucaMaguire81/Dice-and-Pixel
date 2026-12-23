<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US28FollowingTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R407 (USR): guests are redirected to the login page.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $owner = $this->backer();

        $this->get("/users/{$owner->id}/following")->assertRedirect('/login');
    }

    /**
     * R407 (OWN): the owner sees the campaigns they follow.
     */
    public function test_owner_sees_followed_campaigns(): void
    {
        $owner = $this->backer();

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/following");

        $response->assertStatus(200);
        $response->assertSee('Followed campaigns');
        $response->assertSee('Neon Depths');
        $response->assertSee('500.00');
    }

    /**
     * R407 (OWN): campaigns the user does not follow are not listed.
     */
    public function test_unfollowed_campaigns_are_not_listed(): void
    {
        $owner = $this->backer();

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/following");

        $response->assertStatus(200);
        $response->assertDontSee('Moonlit Manor');
    }

    /**
     * R407 (OWN): another authenticated user gets a 403.
     */
    public function test_user_cannot_view_another_users_followed_campaigns(): void
    {
        $owner = $this->backer();
        $other = User::where('email', 'creator1@diceandpixel.pt')->firstOrFail();

        $this->actingAs($other)
            ->get("/users/{$owner->id}/following")
            ->assertForbidden();
    }

    /**
     * R407: users who follow nothing see an empty state.
     */
    public function test_empty_state_when_no_campaigns_are_followed(): void
    {
        $owner = User::where('email', 'creator1@diceandpixel.pt')->firstOrFail();

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/following");

        $response->assertStatus(200);
        $response->assertSee('You are not following any campaign yet');
    }

    private function backer(): User
    {
        return User::where('email', 'backer@diceandpixel.pt')->firstOrFail();
    }
}
