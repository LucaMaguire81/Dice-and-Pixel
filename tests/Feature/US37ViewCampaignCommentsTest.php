<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * US37 — View comments on own campaigns.
 *
 * A campaign creator can read every comment posted on the campaigns they own,
 * optionally filtered by campaign, while other users are forbidden.
 */
class US37ViewCampaignCommentsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/users/2/comments')->assertRedirect('/login');
    }

    public function test_creator_sees_only_comments_from_own_campaigns(): void
    {
        // Creator One owns campaign 1 (Neon Depths) and the archived campaign 13.
        $creator = User::findOrFail(2);

        $response = $this->actingAs($creator)->get('/users/2/comments');

        $response->assertOk();
        $response->assertSee('Comments on my campaigns');
        $response->assertSee('Neon Depths');
        $response->assertSee('Looks great! The pixel art really stands out.');
        $response->assertSee('The atmosphere in the trailer is incredible.');
        $response->assertSee('Loved the latest update. The stretch goal reveal was great.');

        // Campaign 2 belongs to Creator Two and must never leak into this page.
        $response->assertDontSee('Mythic Forge');
        $response->assertDontSee('I backed this on day one. The rulebook previews are excellent.');
    }

    public function test_other_users_cannot_view_a_creators_comments(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)->get('/users/2/comments')->assertForbidden();
    }

    public function test_creator_without_comments_sees_the_empty_state(): void
    {
        // Rui Backer owns no campaigns, so the page is legitimately empty.
        $user = User::findOrFail(10);

        $response = $this->actingAs($user)->get('/users/10/comments');

        $response->assertOk();
        $response->assertSee('Your campaigns have not received any comments yet.');
    }

    public function test_creator_can_filter_by_one_of_their_campaigns(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->get('/users/2/comments?campaign=1')
            ->assertOk()
            ->assertSee('Looks great! The pixel art really stands out.')
            ->assertSee('Neon Depths (3)');

        // Own campaign without comments: empty state for the filter.
        $this->actingAs($creator)
            ->get('/users/2/comments?campaign=13')
            ->assertOk()
            ->assertSee('This campaign has not received any comments yet.');
    }

    public function test_creator_cannot_filter_by_another_creators_campaign(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)->get('/users/2/comments?campaign=2')->assertNotFound();
    }

    public function test_comments_are_ordered_newest_first(): void
    {
        $creator = User::findOrFail(2);

        $response = $this->actingAs($creator)->get('/users/2/comments?campaign=1');

        $response->assertSeeInOrder([
            'Loved the latest update. The stretch goal reveal was great.',
            'The atmosphere in the trailer is incredible.',
            'Looks great! The pixel art really stands out.',
        ]);
    }

    public function test_comments_are_paginated(): void
    {
        $creator = User::findOrFail(2);

        foreach (range(1, 20) as $i) {
            Comment::create([
                'content' => sprintf('Freshest comment #%02d', $i),
                'date' => now()->subMinutes($i),
                'campaign_id' => 1,
                'user_id' => 4,
            ]);
        }

        $firstPage = $this->actingAs($creator)->get('/users/2/comments');
        $firstPage->assertSee('Freshest comment #01');
        $firstPage->assertDontSee('Freshest comment #20');

        $secondPage = $this->actingAs($creator)->get('/users/2/comments?page=2');
        $secondPage->assertSee('Freshest comment #20');
        $secondPage->assertDontSee('Freshest comment #01');
    }

    public function test_my_campaigns_page_links_to_the_comments_page(): void
    {
        $creator = User::findOrFail(2);

        $response = $this->actingAs($creator)->get('/users/2/campaigns');

        $response->assertOk();
        $response->assertSee('Comments');
        $response->assertSee('/users/2/comments?campaign=1', false);
    }

    public function test_profile_links_owner_to_comments_page(): void
    {
        $creator = User::findOrFail(2);

        $response = $this->actingAs($creator)->get('/users/2');

        $response->assertOk();
        $response->assertSee('Comments on my campaigns');
        $response->assertSee('/users/2/comments', false);
    }
}
