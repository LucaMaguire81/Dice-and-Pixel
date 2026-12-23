<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Report;
use App\Models\User;
use App\Support\FormGuidance;
use App\Support\PlatformAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * US41 (R501-R504): Administration dashboard and campaign moderation.
 */
class AdminController extends Controller
{
    public const MAX_MODERATION_REASON_LENGTH = 500;

    /** Campaign statuses the admin filter and moderation accept. */
    private const CAMPAIGN_STATUSES = ['active', 'successful', 'unsuccessful', 'archived', 'suspended'];

    /** Statuses an administrator may set from the moderation form. */
    private const MODERATION_STATUSES = ['active', 'suspended', 'archived'];

    /**
     * R501 (ADM): Administration overview with status counts, users, reports and recent campaigns.
     */
    public function dashboard(): View
    {
        Gate::authorize('viewAnyAdmin', Campaign::class);

        // A single grouped query yields every campaign status count.
        $statusCounts = Campaign::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $campaignCounts = collect(self::CAMPAIGN_STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => (int) ($statusCounts[$status] ?? 0)]);

        $recentCampaigns = Campaign::query()
            ->select('campaign.*')
            ->with(['creator', 'category'])
            ->withRaised()
            ->withBackersCount()
            ->orderByDesc('campaign.created_at')
            ->orderByDesc('campaign.id')
            ->limit(5)
            ->get();

        return view('pages.admin.dashboard', [
            'campaignCounts' => $campaignCounts,
            'totalCampaigns' => (int) $campaignCounts->sum(),
            'totalUsers' => User::query()->count(),
            'pendingReports' => Report::where('status', 'pending')->count(),
            'recentCampaigns' => $recentCampaigns,
            'hasReportsRoute' => Route::has('admin.reports.index'),
            // US51: series rendered as charts and as accessible data tables.
            'analytics' => PlatformAnalytics::dashboard(),
        ]);
    }

    /**
     * R502 (ADM): Manage every campaign with an optional status filter.
     */
    public function campaigns(Request $request): View
    {
        Gate::authorize('viewAnyAdmin', Campaign::class);

        $rawStatus = (string) $request->query('status', '');
        $status = in_array($rawStatus, self::CAMPAIGN_STATUSES, true) ? $rawStatus : null;

        $campaigns = Campaign::query()
            ->select('campaign.*')
            ->with(['creator', 'category'])
            ->withRaised()
            ->withBackersCount()
            ->when($status !== null, fn ($query) => $query->where('campaign.status', $status))
            ->orderByDesc('campaign.created_at')
            ->orderByDesc('campaign.id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.campaigns', [
            'campaigns' => $campaigns,
            'selectedStatus' => $status,
            'statuses' => self::CAMPAIGN_STATUSES,
        ]);
    }

    /**
     * R503 (ADM): Approve (active), suspend or archive any campaign.
     */
    public function moderate(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('moderate', $campaign);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,suspended,archived'],
            'reason' => ['nullable', 'string', 'max:'.self::MAX_MODERATION_REASON_LENGTH],
        ], FormGuidance::messages(), FormGuidance::attributes());

        $status = $validated['status'];
        $reason = trim((string) ($validated['reason'] ?? ''));
        $wasSuspended = $campaign->status === 'suspended';

        // A campaign cannot become active before its opening fee is paid.
        if ($status === 'active' && (! $campaign->is_opening_fee_paid || (! $campaign->isOfficialPlatform() && ! $campaign->deadline?->isFuture()))) {
            return redirect()
                ->route('admin.campaigns.index')
                ->withErrors(['status' => 'This campaign cannot be activated before its opening fee is paid and its deadline is in the future.']);
        }

        try {
            DB::transaction(function () use ($campaign, $status, $wasSuspended): void {
                // Only meaningful at the start of the outermost transaction:
                // nested callers (and the test harness) already opened one.
                if (DB::transactionLevel() === 1) {
                    DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                }
                $this->useAdminSession();

                $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
                if ($status === 'active' && (! $campaign->is_opening_fee_paid || (! $campaign->isOfficialPlatform() && ! $campaign->deadline?->isFuture()))) {
                    throw new \RuntimeException('Campaign cannot be activated.');
                }
                $wasSuspended = $campaign->status === 'suspended';
                $campaign->status = $status;
                $campaign->save();

                // Suspension invalidates contributions (BR02 trigger). Approving the
                // campaign again must make them valid again, otherwise an active
                // campaign would report 0 raised while still holding the money.
                if ($status === 'active' && $wasSuspended) {
                    DB::table('contribution')
                        ->where('campaign_id', $campaign->id)
                        ->update(['is_valid' => true]);
                }
            });
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.campaigns.index')
                ->withErrors(['status' => 'The campaign could not be moderated. Please try again.']);
        }

        $message = match ($status) {
            'active' => $wasSuspended
                ? 'Campaign approved and set to active. Its contributions are valid again.'
                : 'Campaign approved and set to active.',
            'suspended' => 'Campaign suspended. Its contributions were invalidated but remain visible.',
            default => 'Campaign archived.',
        };

        if ($reason !== '') {
            $message .= ' Reason: '.$reason;
        }

        return redirect()
            ->route('admin.campaigns.index')
            ->withSuccess($message);
    }

    /**
     * R504 (ADM): Remove a campaign, or suspend it when it already has contributions.
     */
    public function destroy(Campaign $campaign): RedirectResponse
    {
        Gate::authorize('adminDelete', $campaign);

        try {
            if ($campaign->hasContributions()) {
                // The campaign_edit_guard trigger blocks deletion when contributions exist, so suspend instead.
                DB::transaction(function () use ($campaign): void {
                    // Only meaningful at the start of the outermost transaction:
                    // nested callers (and the test harness) already opened one.
                    if (DB::transactionLevel() === 1) {
                        DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                    }
                    $this->useAdminSession();

                    $campaign->status = 'suspended';
                    $campaign->save();
                });

                return redirect()
                    ->route('admin.campaigns.index')
                    ->withSuccess('Campaign suspended instead of deleted because it has contributions. Contributions remain visible but invalid.');
            }

            DB::transaction(function () use ($campaign): void {
                // Only meaningful at the start of the outermost transaction:
                // nested callers (and the test harness) already opened one.
                if (DB::transactionLevel() === 1) {
                    DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                }
                $this->useAdminSession();

                $campaign->deleteWithDependents();
            });
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.campaigns.index')
                ->withErrors(['campaign' => 'The campaign could not be removed. Please try again.']);
        }

        // US35: uploaded media lives on the public disk, so removing the rows is
        // not enough to reclaim the files of a deleted campaign.
        Storage::disk('public')->deleteDirectory('campaigns/'.$campaign->id);

        return redirect()
            ->route('admin.campaigns.index')
            ->withSuccess('Campaign and its dependent records were deleted.');
    }

    /**
     * Mark the current transaction as an administrator action so the A6
     * campaign_ownership_guard trigger accepts edits to campaigns owned by others.
     */
    private function useAdminSession(): void
    {
        DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
    }
}
