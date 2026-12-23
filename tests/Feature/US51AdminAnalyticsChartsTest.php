<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use App\Support\PlatformAnalytics;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * US51: administration analytics dashboard charts.
 */
class US51AdminAnalyticsChartsTest extends TestCase
{
    private function admin(): User
    {
        return User::findOrFail(1);
    }

    /**
     * Read the JSON payload embedded in the dashboard for Chart.js.
     *
     * @return array<string, array<string, mixed>>
     */
    private function payload(TestResponse $response): array
    {
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '#<script type="application/json" id="dp-analytics-data">(.*?)</script>#s',
            $html
        );

        preg_match('#<script type="application/json" id="dp-analytics-data">(.*?)</script>#s', $html, $matches);

        /** @var array<string, array<string, mixed>> $data */
        $data = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

        return $data;
    }

    public function test_guest_is_redirected_from_the_analytics_dashboard(): void
    {
        $this->get('/admin')->assertStatus(302)->assertRedirect('/login');
    }

    public function test_non_admin_cannot_open_the_analytics_dashboard(): void
    {
        $this->actingAs(User::findOrFail(2))->get('/admin')->assertStatus(403);
    }

    public function test_admin_sees_the_five_analytics_charts(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertOk()
            ->assertSee('Platform analytics')
            ->assertSee('Campaigns by status')
            ->assertSee('Top categories by amount raised')
            ->assertSee('Monetary contributions per month')
            ->assertSee('id="chart-monthly-campaigns"', false)
            ->assertSee('New registered users per month')
            ->assertSee('id="chart-campaign-status"', false)
            ->assertSee('id="chart-top-categories"', false)
            ->assertSee('id="chart-monthly-contributions"', false)
            ->assertSee('id="chart-monthly-users"', false);
    }

    public function test_charts_use_local_assets_and_never_a_cdn(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertSee('js/chart.umd.min.js', false)
            ->assertSee('js/admin-analytics.js', false)
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertDontSee('cdnjs.cloudflare.com');
    }

    public function test_dashboard_does_not_hotlink_external_resources(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->getContent();
        $appUrl = rtrim((string) config('app.url'), '/');

        preg_match_all('/(?:src|href)="(https?:\/\/[^"]+)"/', $html, $matches);

        foreach ($matches[1] as $url) {
            $this->assertStringStartsWith($appUrl, $url, "Unexpected external resource: {$url}");
        }
    }

    public function test_each_chart_has_an_accessible_data_table(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertSee('View data as a table')
            ->assertSee('<details', false)
            ->assertSee('<canvas', false)
            ->assertSee('role="img"', false);

        $this->assertSame(5, substr_count($response->getContent(), 'View data as a table'));
    }

    public function test_payload_contains_the_five_series_with_twelve_months(): void
    {
        $data = $this->payload($this->actingAs($this->admin())->get('/admin'));

        $this->assertSame(
            ['campaignStatus', 'monthlyContributions', 'monthlyUsers', 'monthlyCampaigns', 'topCategories'],
            array_keys($data)
        );
        $this->assertCount(PlatformAnalytics::MONTHS, $data['monthlyContributions']['labels']);
        $this->assertCount(PlatformAnalytics::MONTHS, $data['monthlyContributions']['values']);
        $this->assertCount(PlatformAnalytics::MONTHS, $data['monthlyContributions']['counts']);
        $this->assertCount(PlatformAnalytics::MONTHS, $data['monthlyUsers']['labels']);
        $this->assertCount(PlatformAnalytics::MONTHS, $data['monthlyUsers']['values']);
        $this->assertSame(Carbon::now()->format('M Y'), end($data['monthlyUsers']['labels']));
    }

    public function test_monthly_campaigns_match_creation_dates(): void
    {
        $series = $this->payload($this->actingAs($this->admin())->get('/admin'))['monthlyCampaigns'];
        $month = Carbon::now()->startOfMonth()->subMonths(PlatformAnalytics::MONTHS - 1);
        $expected = [];
        for ($i = 0; $i < PlatformAnalytics::MONTHS; $i++) {
            $expected[$month->format('M Y')] = Campaign::where('created_at', '>=', $month)
                ->where('created_at', '<', $month->copy()->addMonth())->count();
            $month->addMonth();
        }

        $this->assertSame(array_keys($expected), $series['labels']);
        $this->assertSame(array_values($expected), $series['values']);
    }

    public function test_campaign_status_series_matches_the_database(): void
    {
        $data = $this->payload($this->actingAs($this->admin())->get('/admin'));
        $expected = Campaign::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $this->assertCount(5, $data['campaignStatus']['labels']);

        foreach ($data['campaignStatus']['labels'] as $index => $label) {
            $status = strtolower($label);
            $this->assertSame((int) ($expected[$status] ?? 0), $data['campaignStatus']['values'][$index]);
        }

        $this->assertSame(Campaign::count(), array_sum($data['campaignStatus']['values']));
    }

    public function test_monthly_contribution_series_matches_valid_monetary_contributions(): void
    {
        $data = $this->payload($this->actingAs($this->admin())->get('/admin'));
        $start = Carbon::now()->startOfMonth()->subMonths(PlatformAnalytics::MONTHS - 1);

        $expectedCount = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.is_valid', true)
            ->where('contribution.date', '>=', $start)
            ->count();

        $expectedAmount = (float) DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.is_valid', true)
            ->where('contribution.date', '>=', $start)
            ->sum('monetary_contribution.amount');

        $this->assertSame($expectedCount, array_sum($data['monthlyContributions']['counts']));
        $this->assertEqualsWithDelta($expectedAmount, array_sum($data['monthlyContributions']['values']), 0.01);
        $this->assertGreaterThan(0, $expectedCount);
    }

    public function test_top_categories_series_is_limited_and_ordered_by_amount(): void
    {
        $data = $this->payload($this->actingAs($this->admin())->get('/admin'));
        $values = $data['topCategories']['values'];

        $this->assertLessThanOrEqual(5, count($values));
        $this->assertSame(count($data['topCategories']['labels']), count($values));

        $sorted = $values;
        rsort($sorted);
        $this->assertSame($sorted, $values);
    }
}
