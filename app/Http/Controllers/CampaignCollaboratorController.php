<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\User;
use App\Support\FormGuidance;
use App\Support\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * US39: Manage collaborators on a campaign (view, invite by e-mail, remove).
 */
class CampaignCollaboratorController extends Controller
{
    public function index(Campaign $campaign): View
    {
        Gate::authorize('manageCollaborators', $campaign);

        $campaign->load(['category', 'collaborators']);

        return view('pages.campaign_collaborators', [
            'campaign' => $campaign,
            'collaborators' => $campaign->collaborators,
        ]);
    }

    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('manageCollaborators', $campaign);

        if (in_array($campaign->status, ['archived', 'suspended'], true)) {
            return redirect()
                ->route('campaigns.collaborators.index', $campaign->id)
                ->withErrors(['status' => 'Collaborators cannot be modified on an archived or suspended campaign.']);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH],
        ], FormGuidance::messages(), FormGuidance::attributes());

        $collaborator = User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['email']))])
            ->first();

        if (! $collaborator) {
            return redirect()
                ->route('campaigns.collaborators.index', $campaign->id)
                ->withErrors(['email' => 'No user account was found with that e-mail address.'])
                ->withInput();
        }

        if ($collaborator->id === $campaign->user_id) {
            return redirect()
                ->route('campaigns.collaborators.index', $campaign->id)
                ->withErrors(['email' => 'The primary campaign creator is already an owner of this campaign.'])
                ->withInput();
        }

        if (($collaborator->status ?? 'active') !== 'active') {
            return redirect()
                ->route('campaigns.collaborators.index', $campaign->id)
                ->withErrors(['email' => 'Suspended or banned accounts cannot be added as collaborators.'])
                ->withInput();
        }

        if ($campaign->collaborators()->where('users.id', $collaborator->id)->exists()) {
            return redirect()
                ->route('campaigns.collaborators.index', $campaign->id)
                ->withErrors(['email' => 'This user is already a collaborator on this campaign.'])
                ->withInput();
        }

        $campaign->collaborators()->attach($collaborator->id);
        NotificationDispatcher::dispatch('campaignUpdate', $collaborator->id, $campaign->id);

        return redirect()
            ->route('campaigns.collaborators.index', $campaign->id)
            ->withSuccess($collaborator->name.' added as a collaborator.');
    }

    public function destroy(Campaign $campaign, User $user): RedirectResponse
    {
        Gate::authorize('manageCollaborators', $campaign);

        if (! $campaign->collaborators()->where('users.id', $user->id)->exists()) {
            abort(404);
        }

        $campaign->collaborators()->detach($user->id);

        return redirect()
            ->route('campaigns.collaborators.index', $campaign->id)
            ->withSuccess($user->name.' removed from campaign collaborators.');
    }
}
