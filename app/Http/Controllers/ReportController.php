<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Report;
use App\Support\FormGuidance;
use App\Support\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * US26: Submit a report for a publicly visible campaign and notify active administrators.
     */
    public function store(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', [Report::class, $campaign]);

        $hasPendingReport = Report::query()
            ->where('campaign_id', $campaign->id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingReport) {
            $message = 'You already have a pending report for this campaign.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['report' => [$message]],
                ], 422);
            }

            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['report' => $message]);
        }

        $validator = Validator::make(
            $request->all(),
            [
                'reason' => [
                    'required',
                    'string',
                    'min:'.Report::MIN_REASON_LENGTH,
                    'max:'.Report::MAX_REASON_LENGTH,
                ],
            ],
            FormGuidance::messages(),
            FormGuidance::attributes()
        );

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $report = DB::transaction(function () use ($campaign, $validated): Report {
            return Report::create([
                'reason' => trim($validated['reason']),
                'date' => now(),
                'status' => 'pending',
                'campaign_id' => $campaign->id,
                'user_id' => Auth::id(),
            ]);
        });

        // US48: notify the other administrators after the commit, never inside
        // the transaction, because each notification sends an e-mail.
        DB::table('administrator')
            ->join('users', 'users.id', '=', 'administrator.id')
            ->where('users.status', 'active')
            ->where('administrator.id', '!=', Auth::id())
            ->pluck('administrator.id')
            ->each(fn ($adminId) => NotificationDispatcher::dispatch('report', (int) $adminId, $campaign->id));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your report has been submitted for moderation review.',
                'report' => [
                    'id' => $report->id,
                    'reason' => $report->reason,
                    'status' => $report->status,
                    'date' => $report->date?->toIso8601String(),
                    'campaign_id' => $report->campaign_id,
                ],
            ], 201);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('Your report has been submitted for moderation review.');
    }
}
