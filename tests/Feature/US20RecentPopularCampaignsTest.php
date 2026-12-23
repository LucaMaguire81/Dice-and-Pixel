<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US20RecentPopularCampaignsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US20 (PUB): the home page exposes recent and popular campaign sections
     * with accessible headings and landmarks.
     */
    public function test_home_page_shows_recent_and_popular_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Recent campaigns');
        $response->assertSee('Popular campaigns');
        $response->assertSee('id="active-campaigns"', false);
        $response->assertDontSee('id="platform-support-callout"', false);
        $response->assertDontSee('dp-hero mb-5', false);
        $this->get('/?view=recent')->assertOk()
            ->assertSee('id="recent-campaigns"', false)
            ->assertDontSee('id="popular-campaigns"', false);
        $this->get('/?view=popular')->assertOk()
            ->assertSee('id="popular-campaigns"', false)
            ->assertDontSee('id="recent-campaigns"', false);
        $this->get('/?view[]=invalid')->assertOk()
            ->assertSee('id="active-campaigns"', false);
    }

    /**
     * US20: archived, successful and suspended campaigns never leak into the
     * recent or popular sections, even when they have many backers.
     */
    public function test_recent_and_popular_only_include_active_campaigns(): void
    {
        $archived = $this->createCampaign('US20 Archived Leak', now(), 'archived');
        $this->addBackers($archived, 9, 1000.00);

        $successful = $this->createCampaign('US20 Successful Leak', now(), 'successful');
        $this->addBackers($successful, 8, 1000.00);

        $suspended = $this->createCampaign('US20 Suspended Leak', now(), 'suspended');
        $this->addBackers($suspended, 7, 1000.00);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('US20 Archived Leak');
        $response->assertDontSee('US20 Successful Leak');
        $response->assertDontSee('US20 Suspended Leak');

        $recentTitles = Campaign::query()->recent()->get()->pluck('title');
        $popularTitles = Campaign::query()->popular()->get()->pluck('title');

        $this->assertNotContains('US20 Archived Leak', $recentTitles);
        $this->assertNotContains('US20 Successful Leak', $recentTitles);
        $this->assertNotContains('US20 Suspended Leak', $recentTitles);
        $this->assertNotContains('US20 Archived Leak', $popularTitles);
        $this->assertNotContains('US20 Successful Leak', $popularTitles);
        $this->assertNotContains('US20 Suspended Leak', $popularTitles);
    }

    /**
     * US20: recent means the six latest active campaigns by creation date.
     */
    public function test_recent_returns_the_latest_six_active_campaigns_in_order(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->createCampaign("US20 Recent {$i}", now()->subMinutes($i));
        }

        $recent = Campaign::query()->recent()->get();

        $expected = [
            'US20 Recent 1',
            'US20 Recent 2',
            'US20 Recent 3',
            'US20 Recent 4',
            'US20 Recent 5',
            'US20 Recent 6',
        ];

        $this->assertCount(6, $recent);
        $this->assertSame($expected, $recent->pluck('title')->all());
        $this->assertNotContains('US20 Recent 7', $recent->pluck('title'));

        $recentSection = $this->extractSection($this->get('/?view=recent')->getContent(), 'recent-campaigns');
        $this->assertOrderedInHtml($recentSection, $expected);
        $this->assertStringNotContainsString('US20 Recent 7', $recentSection);
    }

    /**
     * US20: popular means the six active campaigns with the most backers,
     * breaking ties with the amount raised and limiting the result to six.
     */
    public function test_popular_orders_by_backers_then_raised_and_limits_to_six(): void
    {
        // Ten backers each; the higher amount raised wins the tie.
        $this->createCampaign('US20 Popular Alpha', now()->subMinutes(7));
        $alpha = Campaign::query()->where('title', 'US20 Popular Alpha')->firstOrFail();
        $this->addBackers($alpha, 10, 100.00);

        $this->createCampaign('US20 Popular Beta', now()->subMinutes(6));
        $beta = Campaign::query()->where('title', 'US20 Popular Beta')->firstOrFail();
        $this->addBackers($beta, 10, 200.00);

        $counts = [
            'US20 Popular Gamma' => [8, 6],
            'US20 Popular Delta' => [7, 5],
            'US20 Popular Epsilon' => [6, 4],
            'US20 Popular Zeta' => [5, 3],
            'US20 Popular Eta' => [4, 2],
        ];

        foreach ($counts as $title => [$backers, $minutes]) {
            $campaign = $this->createCampaign($title, now()->subMinutes($minutes));
            $this->addBackers($campaign, $backers, 100.00);
        }

        $popular = Campaign::query()->popular()->get();

        $expected = [
            'US20 Popular Beta',
            'US20 Popular Alpha',
            'US20 Popular Gamma',
            'US20 Popular Delta',
            'US20 Popular Epsilon',
            'US20 Popular Zeta',
        ];

        $this->assertCount(6, $popular);
        $this->assertSame($expected, $popular->pluck('title')->all());
        $this->assertNotContains('US20 Popular Eta', $popular->pluck('title'));

        // The top two have the same backer count and are ordered by raised amount.
        $this->assertSame(10, (int) $popular[0]->backers_count);
        $this->assertSame(10, (int) $popular[1]->backers_count);
        $this->assertSame(2000.0, (float) $popular[0]->raised);
        $this->assertSame(1000.0, (float) $popular[1]->raised);

        $popularSection = $this->extractSection($this->get('/?view=popular')->getContent(), 'popular-campaigns');
        $this->assertOrderedInHtml($popularSection, $expected);
        $this->assertStringNotContainsString('US20 Popular Eta', $popularSection);
    }

    /**
     * US20: the home page still renders both sections and empty states when
     * there are no active campaigns at all.
     */
    public function test_home_page_does_not_crash_without_active_campaigns(): void
    {
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        Campaign::query()->update(['status' => 'archived']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Recent campaigns');
        $response->assertSee('Popular campaigns');
        $this->get('/?view=recent')->assertSee('There are no active campaigns right now');
        $this->get('/?view=popular')->assertSee('There are no active campaigns right now');
        $response->assertSee('There are no active campaigns right now');
    }

    /**
     * Create an active campaign with a deterministic creation date.
     */
    private function createCampaign(string $title, \DateTimeInterface $createdAt, string $status = 'active'): Campaign
    {
        $campaign = new Campaign([
            'title' => $title,
            'description' => 'Campaign created by the US20 feature test.',
            'goal' => 50000.00,
            'deadline' => now()->addDays(60),
            'status' => $status,
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);

        $campaign->created_at = $createdAt;
        $campaign->save();

        return $campaign;
    }

    /**
     * Add valid monetary contributions so the campaign has a backer count
     * and a raised amount, without using the HTTP flow.
     */
    private function addBackers(Campaign $campaign, int $count, float $amount): void
    {
        $backers = [4, 5, 9, 10];

        for ($i = 0; $i < $count; $i++) {
            $contribution = Contribution::create([
                'user_id' => $backers[$i % count($backers)],
                'campaign_id' => $campaign->id,
                'date' => now()->subDay(),
                'is_valid' => true,
                'is_anonymous' => false,
            ]);

            MonetaryContribution::create([
                'id' => $contribution->id,
                'amount' => $amount,
                'stripe_transaction_id' => 'pi_us20_'.$campaign->id.'_'.$i,
            ]);
        }
    }

    /**
     * Extract the inner HTML of a top-level home page section.
     */
    private function extractSection(string $html, string $id): string
    {
        $pattern = '/<section[^>]*\bid="'.preg_quote($id, '/').'"[^>]*>(.*?)<\/section>/s';

        $this->assertSame(1, preg_match($pattern, $html, $matches), "Section {$id} was not rendered.");

        return $matches[1];
    }

    /**
     * Assert that the given strings appear in the rendered HTML in order.
     *
     * @param  list<string>  $needles
     */
    private function assertOrderedInHtml(string $html, array $needles): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $position = strpos($html, $needle, $offset);

            $this->assertNotFalse($position, "Expected to find '{$needle}' in the rendered HTML.");
            $offset = $position + strlen($needle);
        }
    }
}
