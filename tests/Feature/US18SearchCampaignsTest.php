<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US18SearchCampaignsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R202 / R204 (PUB): search and catalogue share one discovery page that is
     * reachable from the main navigation under a single entry.
     */
    public function test_guest_can_view_discovery_page_and_it_is_linked_in_navigation(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee(route('campaigns.index'));

        foreach (['/campaigns'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $response->assertSee('Campaigns');
            $response->assertSee('Keywords');
            $response->assertSee('Neon Depths');
            $response->assertSee('Mythic Forge');
        }
    }

    /**
     * R204 / IDX04: PostgreSQL full-text search uses tsvector stemming on title and description.
     */
    public function test_full_text_search_uses_postgres_stemming_and_tsvectors(): void
    {
        $response = $this->get('/campaigns?q=platformers&mode=fulltext');

        $response->assertStatus(200);
        $response->assertSee('Neon Depths');
        $response->assertDontSee('Mythic Forge');
    }

    /**
     * R204 / IDX04: full-text search also matches word prefixes, so typing
     * "moon" finds "Moonlit Manor" and "shatte" finds "Shattered Sky" while
     * stemming still applies ("shattere" -> "shatter").
     */
    public function test_full_text_search_matches_word_prefixes_and_stemming(): void
    {
        foreach (['moon', 'moonlit'] as $term) {
            $response = $this->get('/campaigns?q='.$term.'&mode=fulltext');
            $response->assertStatus(200);
            $response->assertSee('Moonlit Manor');
            $response->assertDontSee('Neon Depths');
        }

        foreach (['shatte', 'shattere', 'shatter'] as $term) {
            $response = $this->get('/campaigns?q='.$term.'&mode=fulltext');
            $response->assertStatus(200);
            $response->assertSee('Shattered Sky');
            $response->assertDontSee('Moonlit Manor');
        }
    }

    /**
     * R205: the JSON API applies the same prefix aware full-text search.
     */
    public function test_api_campaigns_full_text_search_matches_prefixes(): void
    {
        $response = $this->getJson('/api/campaigns?q=moon&mode=fulltext');

        $response->assertStatus(200);
        $response->assertHeader('X-Total-Count', '1');
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['title' => 'Moonlit Manor']);
    }

    /**
     * R204: exact match mode finds case-insensitive substrings in title or description.
     */
    public function test_exact_match_search_matches_substring(): void
    {
        $response = $this->get('/campaigns?q=cooperative+board&mode=exact');

        $response->assertStatus(200);
        $response->assertSee('Mythic Forge');
        $response->assertDontSee('Neon Depths');
    }

    /**
     * R204: advanced (full-context) search matches across category, creator, and goal bounds.
     */
    public function test_advanced_full_context_search_matches_category_and_creator_and_goal_bounds(): void
    {
        $byCategory = $this->get('/campaigns?q=Video+Game&mode=advanced');
        $byCategory->assertStatus(200);
        $byCategory->assertSee('Neon Depths');
        $byCategory->assertDontSee('Mythic Forge');

        $byCreator = $this->get('/campaigns?q=Creator+Two&mode=advanced');
        $byCreator->assertStatus(200);
        $byCreator->assertSee('Mythic Forge');
        $byCreator->assertDontSee('Neon Depths');

        $byGoal = $this->get('/campaigns?mode=advanced&min_goal=15000');
        $byGoal->assertStatus(200);
        $byGoal->assertSee('Neon Depths');
        $byGoal->assertDontSee('Mythic Forge');
    }

    /**
     * R204 / R205: archived and suspended campaigns are excluded from search results.
     */
    public function test_search_excludes_archived_and_suspended_campaigns(): void
    {
        $category = Category::firstOrFail();

        Campaign::create([
            'title' => 'Hidden Pixel Quest',
            'description' => 'Archived campaign that should stay hidden.',
            'goal' => 5000.00,
            'deadline' => now()->addDays(20),
            'status' => 'archived',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => 2,
        ]);

        Campaign::create([
            'title' => 'Hidden Suspended Quest',
            'description' => 'Suspended campaign that should stay hidden.',
            'goal' => 5000.00,
            'deadline' => now()->addDays(20),
            'status' => 'suspended',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => 2,
        ]);

        $page = $this->get('/campaigns?q=Hidden');
        $page->assertStatus(200);
        $page->assertDontSee('Hidden Pixel Quest');
        $page->assertDontSee('Hidden Suspended Quest');

        $api = $this->getJson('/api/campaigns?q=Hidden');
        $api->assertStatus(200);
        $api->assertJsonCount(0);
    }

    /**
     * R205 (PUB): JSON API returns campaign summaries matching the A7 CampaignSummary schema.
     */
    public function test_api_campaigns_returns_json_summary_matching_a7_schema(): void
    {
        $response = $this->getJson('/api/campaigns?q=platformer');

        $response->assertStatus(200);
        $response->assertHeader('X-Total-Count', '1');
        $response->assertJsonCount(1);
        $response->assertJsonStructure([
            [
                'id',
                'title',
                'description',
                'goal',
                'deadline',
                'status',
                'created_at',
                'category' => ['id', 'name', 'description'],
                'owner' => ['id', 'name'],
                'raised',
                'backers',
            ],
        ]);
        $response->assertJsonFragment([
            'title' => 'Neon Depths',
            'raised' => 850,
            'backers' => 3,
        ]);
    }

    /**
     * R205: invalid API query parameters return 400 with an error payload.
     */
    public function test_api_campaigns_returns_400_for_invalid_query_parameters(): void
    {
        $response = $this->getJson('/api/campaigns?page=0&per_page=100&mode=invalid');

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Invalid query parameters.',
        ]);
    }

    /**
     * R205: overly long search terms or excessive goal bounds return 400.
     */
    public function test_api_campaigns_rejects_excessive_search_and_goal_bounds(): void
    {
        $tooLongQ = str_repeat('a', \App\Http\Controllers\CampaignSearchController::MAX_QUERY_LENGTH + 1);
        $tooLongCreator = str_repeat('b', \App\Http\Controllers\CampaignSearchController::MAX_CREATOR_LENGTH + 1);
        $excessiveGoal = \App\Models\Campaign::MAX_GOAL + 1;

        $response = $this->getJson(
            "/api/campaigns?q={$tooLongQ}&creator={$tooLongCreator}&min_goal={$excessiveGoal}&max_goal={$excessiveGoal}"
        );

        $response->assertStatus(400)
            ->assertJson(['message' => 'Invalid query parameters.'])
            ->assertJsonStructure(['errors' => ['q', 'creator', 'min_goal', 'max_goal']]);
    }
}
