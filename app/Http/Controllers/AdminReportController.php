<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * US42 (R505, R506): Review reported campaigns as an administrator.
 */
class AdminReportController extends Controller
{
    /** Statuses the report listing may filter by. */
    private const REPORT_STATUSES = ['pending', 'reviewed', 'dismissed'];

    /**
     * R505 (ADM): List reports with an optional status filter.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:pending,reviewed,dismissed'],
        ]);

        $status = $validated['status'] ?? null;

        $reports = Report::query()
            ->with(['campaign', 'reporter'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.reports', [
            'reports' => $reports,
            'selectedStatus' => $status,
            'statuses' => self::REPORT_STATUSES,
        ]);
    }

    /**
     * R506 (ADM): Mark a report as reviewed or dismissed, optionally suspending
     * the reported campaign. Suspension keeps contributions but invalidates them.
     */
    public function review(Request $request, int $reportId): RedirectResponse
    {
        // US42: authorise before resolving the id so that non-administrators get
        // 403 for every id instead of being able to tell existing from missing ones.
        Gate::authorize('viewAny', Report::class);

        $report = Report::findOrFail($reportId);

        Gate::authorize('review', $report);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:reviewed,dismissed'],
            'remove_content' => ['sometimes', 'boolean'],
        ]);

        $newStatus = $validated['status'];
        $removeContent = $request->boolean('remove_content');
        $suspendedCampaign = false;
        $missingCampaign = false;
        $alreadySuspended = false;

        DB::transaction(function () use ($report, $newStatus, $removeContent, &$suspendedCampaign, &$missingCampaign, &$alreadySuspended): void {
            $report->status = $newStatus;
            $report->save();

            if (! $removeContent) {
                return;
            }

            $report->loadMissing('campaign');
            $campaign = $report->campaign;

            if ($campaign === null) {
                $missingCampaign = true;

                return;
            }

            if ($campaign->status === 'suspended') {
                $alreadySuspended = true;

                return;
            }

            // A6 campaign_ownership_guard: mark the transaction as an administrator action.
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            DB::statement("SELECT set_config('app.is_admin', 'true', true)");

            $campaign->status = 'suspended';
            $campaign->save();

            // campaign_suspend_invalidates_contributions trigger invalidates its contributions.
            $suspendedCampaign = true;
        });

        $message = match (true) {
            $suspendedCampaign => 'Report marked as '.$newStatus.' and the reported campaign was suspended. Its contributions were invalidated but kept.',
            $alreadySuspended => 'Report marked as '.$newStatus.'. The reported campaign was already suspended, so no content was changed.',
            $missingCampaign => 'Report marked as '.$newStatus.'. The reported campaign no longer exists, so no content was changed.',
            default => 'Report marked as '.$newStatus.'.',
        };

        return redirect()
            ->route('admin.reports.index')
            ->withSuccess($message);
    }
}
