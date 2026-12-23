<?php

namespace App\Http\Controllers;

use App\Models\AccountAppeal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * US07 (ADM): review suspension and ban appeals.
 */
class AdminAppealController extends Controller
{
    /**
     * List appeals with an optional status filter.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AccountAppeal::class);

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:pending,accepted,rejected'],
        ]);

        $status = $validated['status'] ?? null;

        $appeals = AccountAppeal::query()
            ->with(['user', 'reviewer'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.appeals', [
            'appeals' => $appeals,
            'selectedStatus' => $status,
            'statuses' => AccountAppeal::STATUSES,
        ]);
    }

    /**
     * Accept or reject a pending appeal.
     *
     * Accepting restores the account to active; rejecting keeps its current
     * suspended or banned status. Both decisions are recorded for auditing.
     */
    public function review(Request $request, int $appealId): RedirectResponse
    {
        // US07: authorise before resolving the id so non-administrators get 403
        // for every id instead of being able to tell existing from missing ones.
        Gate::authorize('viewAny', AccountAppeal::class);

        $appeal = AccountAppeal::findOrFail($appealId);

        Gate::authorize('review', $appeal);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:accepted,rejected'],
            'decision_reason' => ['nullable', 'string', 'max:'.AccountAppeal::MAX_DECISION_REASON_LENGTH],
        ]);

        if ($appeal->status !== 'pending') {
            return redirect()
                ->route('admin.appeals.index')
                ->withErrors(['status' => 'This appeal has already been reviewed.']);
        }

        $newStatus = $validated['status'];
        $reason = trim((string) ($validated['decision_reason'] ?? ''));
        $alreadyReviewed = false;

        DB::transaction(function () use ($appeal, $newStatus, $reason, &$alreadyReviewed): void {
            /** @var AccountAppeal $locked */
            $locked = AccountAppeal::query()
                ->whereKey($appeal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                $alreadyReviewed = true;

                return;
            }

            $locked->status = $newStatus;
            $locked->reviewed_by = Auth::id();
            $locked->reviewed_at = now();
            $locked->decision_reason = $reason !== '' ? $reason : null;
            $locked->save();

            if ($newStatus === 'accepted') {
                $user = User::find($locked->user_id);

                if ($user !== null) {
                    $user->status = 'active';
                    $user->save();
                }
            }
        });

        if ($alreadyReviewed) {
            return redirect()
                ->route('admin.appeals.index')
                ->withErrors(['status' => 'This appeal has already been reviewed.']);
        }

        $message = $newStatus === 'accepted'
            ? 'Appeal accepted. The account was restored to active.'
            : 'Appeal rejected. The account status was left unchanged.';

        if ($reason !== '') {
            $message .= ' Reason: '.$reason;
        }

        return redirect()
            ->route('admin.appeals.index')
            ->withSuccess($message);
    }
}
