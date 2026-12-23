<?php

namespace App\Support;

use App\Models\Campaign;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * US51: aggregate the platform activity shown as charts on the administration
 * dashboard. Every series is computed in the database and returned as plain
 * arrays so the view can render both a chart and an accessible data table.
 */
final class PlatformAnalytics
{
    /** Campaign statuses in the order used by the rest of the admin area. */
    private const CAMPAIGN_STATUSES = ['active', 'successful', 'unsuccessful', 'archived', 'suspended'];

    /** Number of months covered by the time series. */
    public const MONTHS = 12;

    /**
     * Build every series consumed by the dashboard.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function dashboard(): array
    {
        return [
            'campaignStatus' => self::campaignStatus(),
            'monthlyContributions' => self::monthlyContributions(),
            'monthlyUsers' => self::monthlyUsers(),
            'monthlyCampaigns' => self::monthlyCreations('campaign', self::MONTHS),
            'topCategories' => self::topCategories(),
        ];
    }

    /**
     * Campaign count per status.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public static function campaignStatus(): array
    {
        $counts = Campaign::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'labels' => array_map(static fn (string $status): string => ucfirst($status), self::CAMPAIGN_STATUSES),
            'values' => array_map(
                static fn (string $status): int => (int) ($counts[$status] ?? 0),
                self::CAMPAIGN_STATUSES
            ),
        ];
    }

    /**
     * Valid monetary contributions per month: amount raised and number of
     * contributions. Months without activity are returned as zero.
     *
     * @return array{labels: list<string>, values: list<float>, counts: list<int>}
     */
    public static function monthlyContributions(int $months = self::MONTHS): array
    {
        [$start, $keys, $labels] = self::monthWindow($months);

        $rows = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.is_valid', true)
            ->where('contribution.date', '>=', $start)
            ->selectRaw("to_char(contribution.date, 'YYYY-MM') as month,
                         coalesce(sum(monetary_contribution.amount), 0) as total,
                         count(*) as contributions")
            ->groupByRaw("to_char(contribution.date, 'YYYY-MM')")
            ->get()
            ->keyBy('month');

        return [
            'labels' => $labels,
            'values' => array_map(
                static fn (string $key): float => round((float) ($rows[$key]->total ?? 0), 2),
                $keys
            ),
            'counts' => array_map(
                static fn (string $key): int => (int) ($rows[$key]->contributions ?? 0),
                $keys
            ),
        ];
    }

    /**
     * New registered users per month. Months without registrations are zero.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public static function monthlyUsers(int $months = self::MONTHS): array
    {
        return self::monthlyCreations('users', $months);
    }

    private static function monthlyCreations(string $table, int $months): array
    {
        [$start, $keys, $labels] = self::monthWindow($months);

        $rows = DB::table($table)
            ->where('created_at', '>=', $start)
            ->selectRaw("to_char(created_at, 'YYYY-MM') as month, count(*) as total")
            ->groupByRaw("to_char(created_at, 'YYYY-MM')")
            ->pluck('total', 'month');

        return [
            'labels' => $labels,
            'values' => array_map(
                static fn (string $key): int => (int) ($rows[$key] ?? 0),
                $keys
            ),
        ];
    }

    /**
     * Categories with the largest sum of valid monetary contributions.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    public static function topCategories(int $limit = 5): array
    {
        $rows = DB::table('campaign')
            ->join('category', 'category.id', '=', 'campaign.category_id')
            ->join('contribution', 'contribution.campaign_id', '=', 'campaign.id')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.is_valid', true)
            ->selectRaw('category.name as category, sum(monetary_contribution.amount) as total')
            ->groupBy('category.id', 'category.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        return [
            'labels' => $rows->pluck('category')->map(static fn ($name): string => (string) $name)->all(),
            'values' => $rows->pluck('total')
                ->map(static fn ($total): float => round((float) $total, 2))
                ->all(),
        ];
    }

    /**
     * Build the month keys/labels and the inclusive lower bound for a window
     * ending in the current month.
     *
     * @return array{0: Carbon, 1: list<string>, 2: list<string>}
     */
    private static function monthWindow(int $months): array
    {
        $months = max(1, $months);
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $keys = [];
        $labels = [];
        $cursor = $start->copy();

        for ($i = 0; $i < $months; $i++) {
            $keys[] = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
            $cursor->addMonth();
        }

        return [$start, $keys, $labels];
    }
}
