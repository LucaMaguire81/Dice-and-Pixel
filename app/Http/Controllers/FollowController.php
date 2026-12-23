<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FollowController extends Controller
{
    /**
     * US24 / R404: follow a campaign for the authenticated user.
     */
    public function store(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        // R404 (USR): only active authenticated users may follow a campaign.
        Gate::authorize('follow', [Follow::class, $campaign]);

        // The composite key (user_id, campaign_id) keeps the operation idempotent,
        // so a repeated request never creates a duplicate row.
        $created = Follow::query()->insertOrIgnore([
            'user_id' => Auth::id(),
            'campaign_id' => $campaign->id,
            'followed_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'following' => true,
                'followers' => $this->followersCount($campaign),
                'message' => $created === 0
                    ? 'You are already following this campaign.'
                    : 'You are now following this campaign.',
            ], $created === 0 ? 200 : 201);
        }

        if ($created === 0) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['follow' => 'You are already following this campaign.']);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('You are now following this campaign.');
    }

    /**
     * US24 / R405: unfollow a campaign for the authenticated user.
     */
    public function destroy(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        // R405 (USR): only active authenticated users may unfollow a campaign.
        Gate::authorize('unfollow', [Follow::class, $campaign]);

        // Scope the deletion to the authenticated user so another user's follow
        // can never be changed.
        $deleted = Follow::query()
            ->where('user_id', Auth::id())
            ->where('campaign_id', $campaign->id)
            ->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'following' => false,
                'followers' => $this->followersCount($campaign),
                'message' => $deleted === 0
                    ? 'You are not following this campaign.'
                    : 'You are no longer following this campaign.',
            ]);
        }

        if ($deleted === 0) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['follow' => 'You are not following this campaign.']);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('You are no longer following this campaign.');
    }

    /**
     * US28 / R407 / UI22: show the campaigns followed by the authenticated owner.
     */
    public function index(User $user): View
    {
        // R407 (USR, OWN): another user's followed list returns 403.
        Gate::authorize('viewOwn', [Follow::class, $user]);

        $follows = Follow::query()
            ->where('user_id', $user->id)
            ->with([
                'campaign' => fn ($query) => $query->withRaised()->with('category'),
            ])
            ->orderByDesc('followed_at')
            ->paginate(12);

        return view('pages.following', [
            'owner' => $user,
            'follows' => $follows,
        ]);
    }

    public function updateDigestPreference(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('viewOwn', [Follow::class, $user]);
        $validated = $request->validate(['monthly_digest_enabled' => ['required', 'boolean']]);
        $user->monthly_digest_enabled = (bool) $validated['monthly_digest_enabled'];
        $user->save();

        return redirect()->route('users.following', $user->id)->withSuccess('Monthly summary preference saved.');
    }

    /**
     * Current follower total, shared by the AJAX responses.
     */
    private function followersCount(Campaign $campaign): int
    {
        return Follow::query()->where('campaign_id', $campaign->id)->count();
    }
}
