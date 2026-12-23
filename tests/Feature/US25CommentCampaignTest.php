<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US25CommentCampaignTest extends TestCase
{
    use DatabaseTransactions;

    public function test_campaign_comments_are_paginated_with_a_total(): void
    {
        $campaign = Campaign::findOrFail(1);
        for ($i = 1; $i <= 18; $i++) {
            Comment::create([
                'campaign_id' => $campaign->id,
                'user_id' => 4,
                'content' => 'Pagination example '.$i.' end',
                'date' => now()->addSeconds($i),
            ]);
        }

        $total = $campaign->comments()->count();
        $this->get('/campaigns/1')->assertOk()
            ->assertSee('id="comments-count">'.$total, false)
            ->assertSee('Pagination example 18 end')
            ->assertDontSee('Pagination example 1 end')
            ->assertSee('comments_page=2', false);
        $this->get('/campaigns/1?comments_page=2')->assertOk()
            ->assertSee('Pagination example 1 end')
            ->assertDontSee('Pagination example 18 end');
    }

    /**
     * R403: guests are redirected to login before they can post a comment.
     */
    public function test_guest_is_redirected_when_posting_a_comment(): void
    {
        $response = $this->post('/campaigns/1/comments', [
            'content' => 'A guest should not be able to comment.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * R403: an authenticated user can comment and the comment appears on the campaign page.
     */
    public function test_authenticated_user_can_post_a_comment(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);
        $content = 'This campaign looks fantastic. Count me in!';

        $response = $this->actingAs($user)->post("/campaigns/{$campaign->id}/comments", [
            'content' => $content,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comment', [
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'content' => $content,
        ]);

        // The campaign creator is notified when someone else comments.
        $this->assertDatabaseHas('notification', [
            'campaign_id' => $campaign->id,
            'user_id' => $campaign->user_id,
            'type' => 'comment',
        ]);

        $showResponse = $this->actingAs($user)->get("/campaigns/{$campaign->id}");
        $showResponse->assertOk();
        $showResponse->assertSee($content);
        $showResponse->assertSee($user->name);
    }

    /**
     * R403: empty comment content redirects back to the campaign with validation errors.
     */
    public function test_empty_comment_redirects_back_with_validation_errors(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)->post("/campaigns/{$campaign->id}/comments", [
            'content' => '',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasErrors(['content']);
    }

    /**
     * R403: archived campaigns cannot receive comments, even from their owner.
     */
    public function test_archived_campaign_comments_are_rejected(): void
    {
        $campaign = Campaign::findOrFail(13);
        $owner = User::findOrFail($campaign->user_id);
        $otherUser = User::findOrFail(4);

        $this->actingAs($otherUser)->post("/campaigns/{$campaign->id}/comments", [
            'content' => 'This should be rejected.',
        ])->assertForbidden();

        $this->actingAs($owner)->post("/campaigns/{$campaign->id}/comments", [
            'content' => 'The owner should not be able to comment on an archived campaign.',
        ])->assertForbidden();
    }

    /**
     * R409: the comments API returns the expected JSON and 404s for unknown campaigns.
     */
    public function test_comments_api_returns_json_and_404_for_unknown_campaign(): void
    {
        $response = $this->getJson('/api/campaigns/1/comments');

        $response->assertOk();
        $response->assertJsonStructure([
            '*' => [
                'id',
                'content',
                'date',
                'author' => ['id', 'name'],
            ],
        ]);
        $response->assertJsonFragment([
            'content' => 'Loved the latest update. The stretch goal reveal was great.',
            'author' => [
                'id' => 5,
                'name' => 'Google User',
            ],
        ]);

        $this->getJson('/api/campaigns/999999/comments')->assertNotFound();
    }

    /**
     * R409: archived campaign comments stay visible to the owner but 404 for everyone else.
     */
    public function test_comments_api_hides_archived_campaigns_from_non_owners(): void
    {
        $campaign = Campaign::findOrFail(13);
        $owner = User::findOrFail($campaign->user_id);
        $otherUser = User::findOrFail(4);

        $this->actingAs($owner)->getJson("/api/campaigns/{$campaign->id}/comments")->assertOk();
        $this->actingAs($otherUser)->getJson("/api/campaigns/{$campaign->id}/comments")->assertNotFound();
        $this->getJson("/api/campaigns/{$campaign->id}/comments")->assertNotFound();
    }

    /**
     * R203 / US25: seeded comments are visible on the campaign details page.
     */
    public function test_seeded_comments_are_visible_on_campaign_details(): void
    {
        $response = $this->get('/campaigns/1');

        $response->assertOk();
        $response->assertSee('Comments');
        $response->assertSee('Looks great! The pixel art really stands out.');
        $response->assertSee('Loved the latest update. The stretch goal reveal was great.');
        $response->assertSee('Backer');
    }

    /**
     * R403: AJAX comment requests receive the created comment as JSON.
     */
    public function test_comment_store_returns_json_for_ajax_requests(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)->postJson("/campaigns/{$campaign->id}/comments", [
            'content' => 'AJAX comment',
        ]);

        $response->assertCreated()
            ->assertJsonPath('comment.content', 'AJAX comment')
            ->assertJsonPath('comment.author.id', $user->id)
            ->assertJsonStructure([
                'message',
                'comment' => ['id', 'content', 'date', 'author' => ['id', 'name']],
                'comments_count',
            ]);
    }

    /**
     * R403: AJAX validation failures return 422 JSON errors.
     */
    public function test_comment_store_returns_validation_errors_as_json(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);

        $this->actingAs($user)
            ->postJson("/campaigns/{$campaign->id}/comments", ['content' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('content');
    }

    /**
     * R403: comments exceeding the maximum length are rejected on both web and JSON endpoints.
     */
    public function test_comment_exceeding_max_length_is_rejected(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);
        $tooLong = str_repeat('a', Comment::MAX_CONTENT_LENGTH + 1);

        $webResponse = $this->actingAs($user)->post("/campaigns/{$campaign->id}/comments", [
            'content' => $tooLong,
        ]);

        $webResponse->assertStatus(302);
        $webResponse->assertRedirect("/campaigns/{$campaign->id}");
        $webResponse->assertSessionHasErrors(['content']);

        $this->actingAs($user)
            ->postJson("/campaigns/{$campaign->id}/comments", ['content' => $tooLong])
            ->assertStatus(422)
            ->assertJsonValidationErrors('content');

        $this->assertDatabaseMissing('comment', [
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'content' => $tooLong,
        ]);
    }

    /**
     * R403: comments at the maximum length are accepted and rendered with wrapping class.
     */
    public function test_comment_at_max_length_is_accepted_and_rendered(): void
    {
        $campaign = Campaign::findOrFail(1);
        $user = User::findOrFail(4);
        $maxContent = str_repeat('a', Comment::MAX_CONTENT_LENGTH);

        $response = $this->actingAs($user)->post("/campaigns/{$campaign->id}/comments", [
            'content' => $maxContent,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comment', [
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'content' => $maxContent,
        ]);

        $showResponse = $this->actingAs($user)->get("/campaigns/{$campaign->id}");
        $showResponse->assertOk();
        $showResponse->assertSee('dp-comment-content');
        $showResponse->assertSee($maxContent);
    }
}
