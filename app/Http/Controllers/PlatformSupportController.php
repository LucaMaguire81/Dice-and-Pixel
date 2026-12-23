<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlatformSupportController extends Controller
{
    /**
     * US49 (Innovation): Display the official Dice & Pixel platform support campaign page.
     */
    public function show(Request $request): View
    {
        $campaign = Campaign::officialPlatformCampaign();
        abort_if(! $campaign, 404);

        $campaign->load(['category', 'creator']);
        $comments = $campaign->comments()->with('author')->paginate(15, ['*'], 'comments_page')->withQueryString();

        $raised = $campaign->raisedAmount();
        $fundingPercentage = $campaign->fundingPercentage($raised);
        $backersCount = $campaign->uniqueSupportersCount();
        $likesCount = $campaign->nonMonetaryCount('like');
        $userDonated = $campaign->donatedAmountBy(Auth::id());

        $publicLeaders = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->join('users', 'users.id', '=', 'contribution.user_id')
            ->where('contribution.campaign_id', $campaign->id)
            ->where('contribution.is_valid', true)
            ->where('contribution.is_anonymous', false)
            ->whereNotNull('contribution.user_id')
            ->groupBy('users.id', 'users.name', 'users.equipped_platform_tier')
            ->selectRaw('users.id as user_id, users.name, users.equipped_platform_tier, SUM(monetary_contribution.amount) as total_amount, MAX(contribution.date) as latest_date')
            ->orderByDesc('total_amount')
            ->orderByDesc('latest_date')
            ->limit(10)
            ->get()
            ->map(static function (object $row): array {
                $total = (float) $row->total_amount;
                $tierState = Campaign::platformPersonalMilestoneState($total, $row->equipped_platform_tier);

                return [
                    'isAnonymous' => false,
                    'userId' => (int) $row->user_id,
                    'name' => $row->name,
                    'totalAmount' => $total,
                    'latestDate' => (string) $row->latest_date,
                    'tier' => $tierState['tier'],
                    'tierSlug' => $tierState['tierSlug'],
                    'tierLabel' => $tierState['tierLabel'],
                    'tierIcon' => $tierState['tierIcon'],
                ];
            });

        $anonymousLeaders = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $campaign->id)
            ->where('contribution.is_valid', true)
            ->where(function ($query): void {
                $query->where('contribution.is_anonymous', true)
                    ->orWhereNull('contribution.user_id');
            })
            ->select('monetary_contribution.amount as total_amount', 'contribution.date as latest_date')
            ->orderByDesc('monetary_contribution.amount')
            ->orderByDesc('contribution.date')
            ->limit(10)
            ->get()
            ->map(static fn (object $row): array => [
                'isAnonymous' => true,
                'userId' => null,
                'name' => 'Anonymous backer',
                'totalAmount' => (float) $row->total_amount,
                'latestDate' => (string) $row->latest_date,
                'tier' => 0,
                'tierSlug' => 'none',
                'tierLabel' => null,
                'tierIcon' => null,
            ]);

        $topSupporters = $publicLeaders
            ->concat($anonymousLeaders)
            ->sort(static function (array $a, array $b): int {
                $amountCmp = $b['totalAmount'] <=> $a['totalAmount'];

                return $amountCmp !== 0 ? $amountCmp : strcmp($b['latestDate'], $a['latestDate']);
            })
            ->take(10)
            ->values();

        $canAcceptDonations = $campaign->canAcceptContributions();
        $canDonate = Auth::check()
            && $canAcceptDonations
            && Auth::user()->can('create', [Contribution::class, $campaign]);

        return view('pages.platform_support', [
            'campaign' => $campaign,
            'comments' => $comments,
            'raised' => $raised,
            'fundingPercentage' => $fundingPercentage,
            'backersCount' => $backersCount,
            'likesCount' => $likesCount,
            'userDonated' => $userDonated,
            'topSupporters' => $topSupporters,
            'presets' => Campaign::PLATFORM_DONATION_PRESETS,
            'milestoneState' => Campaign::platformMilestoneState($raised),
            'personalMilestoneState' => Campaign::platformPersonalMilestoneState(
                $userDonated,
                Auth::user()?->equipped_platform_tier
            ),
            'canAcceptDonations' => $canAcceptDonations,
            'canDonate' => $canDonate,
            'paymentCancelled' => $request->query('payment') === 'cancelled',
        ]);
    }
}
