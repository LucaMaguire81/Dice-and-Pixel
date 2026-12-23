<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CampaignUpdateController extends Controller
{
    /**
     * US38: aggregated updates from every campaign the authenticated user
     * participates in, optionally filtered by one of those campaigns.
     */
    public function index(Request $request, User $user): View
    {
        Gate::authorize('viewParticipating', [CampaignUpdate::class, $user]);

        $validated = $request->validate([
            'campaign' => ['nullable', 'integer'],
        ]);

        $campaigns = Campaign::query()
            ->participatedBy($user->id)
            ->withCount('updates')
            ->orderBy('title')
            ->get();

        $selectedCampaignId = isset($validated['campaign']) ? (int) $validated['campaign'] : null;

        // Filtering by a campaign the user does not participate in is a missing
        // resource rather than a permission problem.
        if ($selectedCampaignId !== null) {
            abort_unless($campaigns->contains('id', $selectedCampaignId), 404);
        }

        $updates = CampaignUpdate::query()
            ->whereHas('campaign', fn ($query) => $query->participatedBy($user->id))
            ->when($selectedCampaignId !== null, fn ($query) => $query->where('campaign_id', $selectedCampaignId))
            ->with('campaign.category')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.participating_updates', [
            'owner' => $user,
            'updates' => $updates,
            'campaigns' => $campaigns,
            'selectedCampaignId' => $selectedCampaignId,
            'totalUpdates' => $campaigns->sum('updates_count'),
        ]);
    }
}
