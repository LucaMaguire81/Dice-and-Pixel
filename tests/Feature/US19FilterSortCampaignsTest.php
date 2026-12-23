<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\Comment;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\NonMonetaryContribution;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US19FilterSortCampaignsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R202 (PUB): /campaigns supports filtering by category, status, and deadline.
     */
    public function test_campaigns_page_filters_by_category_status_and_deadline(): void
    {
        Campaign::create([
            'title' => 'Victory Quest',
            'description' => 'Successfully funded board RPG.',
            'goal' => 8000.00,
            'deadline' => now()->addDays(45),
            'status' => 'successful',
            'is_opening_fee_paid' => true,
            'category_id' => 2,
            'user_id' => 2,
        ]);

        Campaign::create([
            'title' => 'Rapid Dice',
            'description' => 'Fast-paced indie arcade game.',
            'goal' => 4000.00,
            'deadline' => now()->addDays(3),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 3,
        ]);

        $byCategory = $this->get('/campaigns?category=1');
        $byCategory->assertStatus(200);
        $byCategory->assertSee('Neon Depths');
        $byCategory->assertSee('Rapid Dice');
        $byCategory->assertDontSee('Mythic Forge');
        $byCategory->assertDontSee('Victory Quest');

        $byStatus = $this->get('/campaigns?status=successful');
        $byStatus->assertStatus(200);
        $byStatus->assertSee('Victory Quest');
        $byStatus->assertDontSee('Neon Depths');
        $byStatus->assertDontSee('Mythic Forge');

        $byPresetDeadline = $this->get('/campaigns?deadline=7days');
        $byPresetDeadline->assertStatus(200);
        $byPresetDeadline->assertSee('Rapid Dice');
        $byPresetDeadline->assertDontSee('Neon Depths');
        $byPresetDeadline->assertDontSee('Mythic Forge');

        $cutoffDate = now()->addDays(5)->format('Y-m-d');
        $byExactDate = $this->get("/campaigns?deadline={$cutoffDate}");
        $byExactDate->assertStatus(200);
        $byExactDate->assertSee('Rapid Dice');
        $byExactDate->assertDontSee('Neon Depths');
    }

    /**
     * R202 (PUB): /campaigns supports sorting by recent, popular, and deadline.
     */
    public function test_campaigns_page_sorts_by_recent_popular_and_deadline(): void
    {
        $popular = $this->get('/campaigns?category=1&sort=popular');
        $popular->assertStatus(200);
        $popular->assertSeeInOrder(['Pixel Arena', 'Retro Racer', 'Neon Depths']);

        $deadline = $this->get('/campaigns?sort=deadline');
        $deadline->assertStatus(200);
        $deadline->assertSeeInOrder(['Dungeon Delvers', 'Nightmare Circuit']);

        Campaign::create([
            'title' => 'Fresh Arrival',
            'description' => 'Brand new indie game campaign.',
            'goal' => 6000.00,
            'deadline' => now()->addDays(50),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);

        $recent = $this->get('/campaigns?sort=recent');
        $recent->assertStatus(200);
        $recent->assertSeeInOrder(['Fresh Arrival', 'Neon Depths']);
    }

    /**
     * R204 (PUB): /search combines keyword queries with category/status/deadline filters and sorting.
     */
    public function test_search_page_combines_keyword_with_filters_and_sorting(): void
    {
        Campaign::create([
            'title' => 'Pixel Tabletop',
            'description' => 'A pixel art dice board game.',
            'goal' => 7000.00,
            'deadline' => now()->addDays(15),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 2,
            'user_id' => 3,
        ]);

        $filtered = $this->get('/campaigns?q=pixel&category=2');
        $filtered->assertStatus(200);
        $filtered->assertSee('Pixel Tabletop');
        $filtered->assertDontSee('Neon Depths');

        $sorted = $this->get('/campaigns?q=pixel&sort=deadline');
        $sorted->assertStatus(200);
        $sorted->assertSeeInOrder(['Pixel Tabletop', 'Neon Depths']);
    }

    /**
     * R205 (PUB): /api/campaigns supports category, status, deadline filtering and sorting
     * while never exposing archived or suspended campaigns.
     */
    public function test_api_campaigns_supports_category_status_deadline_and_sort(): void
    {
        $filtered = $this->getJson('/api/campaigns?category=2&status=active');
        $filtered->assertStatus(200);
        $filtered->assertJsonCount(2);
        $filtered->assertJsonFragment(['title' => 'Mythic Forge']);
        $filtered->assertJsonFragment(['title' => 'Dungeon Delvers']);

        $popular = $this->getJson('/api/campaigns?sort=popular');
        $popular->assertStatus(200);
        $popularData = $popular->json();
        $this->assertSame('Dungeon Delvers', $popularData[0]['title']);
        $this->assertSame('Ironclad', $popularData[1]['title']);

        $deadline = $this->getJson('/api/campaigns?sort=deadline&status=active');
        $deadline->assertStatus(200);
        $deadlineData = $deadline->json();
        $this->assertSame('Dungeon Delvers', $deadlineData[0]['title']);
        $this->assertSame('Nightmare Circuit', $deadlineData[1]['title']);

        $archived = $this->getJson('/api/campaigns?status=archived');
        $archived->assertStatus(200);
        $archived->assertJsonCount(0);
    }

    /**
     * R205: invalid filter or sort parameters return 400 JSON error.
     */
    public function test_api_campaigns_rejects_invalid_filter_and_sort_parameters_with_400(): void
    {
        $response = $this->getJson('/api/campaigns?sort=invalid&deadline=not-a-date&status=unknown');

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Invalid query parameters.',
        ]);
    }

    /**
     * R205: the catalogue cards need the number of progress updates per campaign.
     */
    public function test_api_campaigns_includes_updates_count(): void
    {
        $campaign = Campaign::where('title', 'Neon Depths')->firstOrFail();

        $response = $this->getJson('/api/campaigns?category=1');

        $response->assertOk();

        $entry = collect($response->json())->firstWhere('title', 'Neon Depths');

        $this->assertNotNull($entry);
        $this->assertArrayHasKey('updates_count', $entry);
        $this->assertSame($campaign->updates()->count(), $entry['updates_count']);
    }

    /**
     * US19: sort=active orders campaigns by 30-day activity cascade
     * (monetary contributions -> non-monetary support -> comments -> updates)
     * and ignores activity older than 30 days.
     */
    public function test_most_active_sort_uses_30_day_activity_priority_cascade(): void
    {
        $marker = 'ActiveCascadeTest';

        $staleCampaign = Campaign::create([
            'title' => "{$marker} Stale",
            'description' => 'Only has activity older than 30 days.',
            'goal' => 1000,
            'deadline' => now()->addDays(40),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);
        $oldContribution = Contribution::create([
            'date' => now()->subDays(45),
            'is_anonymous' => false,
            'is_valid' => true,
            'user_id' => 4,
            'campaign_id' => $staleCampaign->id,
        ]);
        MonetaryContribution::create([
            'id' => $oldContribution->id,
            'amount' => 500.00,
            'stripe_transaction_id' => 'pi_active_stale_001',
        ]);

        $updatesCampaign = Campaign::create([
            'title' => "{$marker} Updates",
            'description' => 'Has a recent progress update.',
            'goal' => 1000,
            'deadline' => now()->addDays(40),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);
        CampaignUpdate::create([
            'title' => 'Recent devlog',
            'content' => 'Progress update within 30 days.',
            'date' => now()->subDays(2),
            'campaign_id' => $updatesCampaign->id,
        ]);

        $commentsCampaign = Campaign::create([
            'title' => "{$marker} Comments",
            'description' => 'Has a recent comment.',
            'goal' => 1000,
            'deadline' => now()->addDays(40),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);
        Comment::create([
            'content' => 'Excited for this release!',
            'date' => now()->subDays(3),
            'campaign_id' => $commentsCampaign->id,
            'user_id' => 4,
        ]);

        $likesCampaign = Campaign::create([
            'title' => "{$marker} Likes",
            'description' => 'Has a recent non-monetary like.',
            'goal' => 1000,
            'deadline' => now()->addDays(40),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);
        $likeContribution = Contribution::create([
            'date' => now()->subDays(4),
            'is_anonymous' => false,
            'is_valid' => true,
            'user_id' => 4,
            'campaign_id' => $likesCampaign->id,
        ]);
        NonMonetaryContribution::create([
            'id' => $likeContribution->id,
            'type' => 'like',
        ]);

        $monetaryCampaign = Campaign::create([
            'title' => "{$marker} Monetary",
            'description' => 'Has a recent valid monetary contribution.',
            'goal' => 1000,
            'deadline' => now()->addDays(40),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);
        $recentContribution = Contribution::create([
            'date' => now()->subDays(5),
            'is_anonymous' => false,
            'is_valid' => true,
            'user_id' => 4,
            'campaign_id' => $monetaryCampaign->id,
        ]);
        MonetaryContribution::create([
            'id' => $recentContribution->id,
            'amount' => 25.00,
            'stripe_transaction_id' => 'pi_active_recent_002',
        ]);

        $expectedOrder = [
            "{$marker} Monetary",
            "{$marker} Likes",
            "{$marker} Comments",
            "{$marker} Updates",
            "{$marker} Stale",
        ];

        $this->get("/campaigns?q={$marker}&mode=exact&sort=active")
            ->assertOk()
            ->assertSee('Most active')
            ->assertSeeInOrder($expectedOrder);

        $apiResponse = $this->getJson("/api/campaigns?q={$marker}&mode=exact&sort=active");
        $apiResponse->assertOk();
        $this->assertSame($expectedOrder, array_column($apiResponse->json(), 'title'));

        $this->getJson('/api/campaigns?sort=relevance')->assertStatus(400);
    }
}
