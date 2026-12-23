<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\Category;
use App\Models\Follow;
use App\Models\Media;
use App\Models\Report;
use App\Models\User;
use App\Support\FormGuidance;
use App\Support\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CampaignController extends Controller
{
    private const COVER_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.Media::MAX_IMAGE_KB];

    private function deadlineRules(): array
    {
        $today = now(Campaign::DEADLINE_TIMEZONE)->startOfDay();

        return [
            'bail', 'required', 'string', 'date_format:Y-m-d,Y-m-d\TH:i,Y-m-d H:i:s',
            'after_or_equal:'.$today->toDateString(),
            'before_or_equal:'.$today->copy()->addYears(Campaign::MAX_DEADLINE_YEARS)->endOfDay()->toDateTimeString(),
        ];
    }

    /**
     * US21 (R301 / UI13): Show the campaign creation form.
     */
    public function create(): View
    {
        Gate::authorize('create', Campaign::class);

        $categories = Category::orderBy('name')->get();

        return view('pages.campaign_create', [
            'categories' => $categories,
        ]);
    }

    /**
     * US21 (R302): Validate campaign data and execute TRAN05 to create and activate the campaign.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Campaign::class);

        // Validate the future deadline, positive goal and opening-fee confirmation.
        $saveAsDraft = $request->boolean('save_as_draft');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:'.Campaign::MAX_TITLE_LENGTH],
            'description' => ['required', 'string', 'max:'.Campaign::MAX_DESCRIPTION_LENGTH],
            'category_id' => ['required', 'integer', 'exists:category,id'],
            'goal' => ['required', 'numeric', 'gt:0', 'max:'.Campaign::MAX_GOAL],
            'deadline' => $this->deadlineRules(),
            'pay_opening_fee' => $saveAsDraft ? ['nullable'] : ['accepted'],
            'cover_image' => self::COVER_RULES,
        ], FormGuidance::messages() + ['deadline.after_or_equal' => 'Choose today or a later date.'], FormGuidance::attributes());

        // TRAN05 (EBD): Insert campaign as archived/unpaid first, then activate once fee is confirmed
        $uploadedCover = null;
        try {
            $campaign = DB::transaction(function () use ($validated, $saveAsDraft, &$uploadedCover) {
                // Pass authenticated user ID to PostgreSQL session for campaign_ownership_guard trigger
                DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);

                $campaign = Campaign::create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'goal' => $validated['goal'],
                    'deadline' => Campaign::deadlineForDay($validated['deadline']),
                    'status' => 'archived',
                    'is_opening_fee_paid' => false,
                    'category_id' => $validated['category_id'],
                    'user_id' => Auth::id(),
                ]);

                if (! $saveAsDraft) {
                    // The campaign_opening_fee_guard trigger activates the campaign only after the opening fee is marked paid
                    $campaign->status = 'active';
                    $campaign->is_opening_fee_paid = true;
                }

                if (isset($validated['cover_image'])) {
                    $uploadedCover = $this->storeCover($campaign, $validated['cover_image']);
                    $campaign->cover_path = $uploadedCover;
                }

                $campaign->save();

                return $campaign;
            });
        } catch (Throwable $exception) {
            if ($uploadedCover !== null) {
                Storage::disk('public')->delete($uploadedCover);
            }

            throw $exception;
        }

        if ($saveAsDraft) {
            return redirect()
                ->route('campaigns.openingFee.show', $campaign->id)
                ->withSuccess('Campaign draft saved. Pay the opening fee below to publish your campaign.');
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('Campaign created successfully.');
    }

    /**
     * US50: Show the opening fee payment page for an unpaid campaign.
     */
    public function showOpeningFee(Campaign $campaign): View|RedirectResponse
    {
        Gate::authorize('payOpeningFee', $campaign);

        if ($campaign->status === 'suspended') {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Opening fee cannot be paid for a suspended campaign.']);
        }

        return view('pages.campaign_opening_fee', [
            'campaign' => $campaign,
            'feeAmount' => $campaign->openingFeeAmount(),
        ]);
    }

    /**
     * US50: Confirm opening fee payment and activate the campaign.
     */
    public function payOpeningFee(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('payOpeningFee', $campaign);

        if ($campaign->status === 'suspended') {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Opening fee cannot be paid for a suspended campaign.']);
        }

        if ($campaign->is_opening_fee_paid) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withSuccess('The opening fee for this campaign has already been paid.');
        }

        $request->validate([
            'confirm_opening_fee' => ['accepted'],
        ], FormGuidance::messages(), FormGuidance::attributes());

        DB::transaction(function () use ($campaign): void {
            $locked = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
            Gate::authorize('payOpeningFee', $locked);

            if ($locked->status === 'suspended' || ! $locked->deadline?->isFuture()) {
                throw ValidationException::withMessages(['deadline' => 'Choose a new deadline before activating this campaign.']);
            }
            if ($locked->is_opening_fee_paid) {
                return;
            }

            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            DB::statement("SELECT set_config('app.is_admin', 'false', true)");

            $locked->is_opening_fee_paid = true;
            $locked->status = 'active';
            $locked->save();
        });

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('Opening fee of '.number_format($campaign->openingFeeAmount(), 2).' EUR paid. Your campaign is now active!');
    }

    /**
     * R203 (UI12): Display campaign details and funding progress.
     */
    public function show(Request $request, Campaign $campaign): View|RedirectResponse
    {
        Gate::authorize('view', $campaign);

        if ($campaign->isOfficialPlatform()) {
            return redirect()->route('platform.support');
        }

        $campaign->load(['category', 'creator', 'collaborators']);

        $comments = $campaign->comments()->with('author')->paginate(15, ['*'], 'comments_page')->withQueryString();
        $updates = $campaign->updates()->paginate(15, ['*'], 'updates_page')->withQueryString();
        $media = $campaign->media()->paginate(12, ['*'], 'media_page')->withQueryString();

        $contributions = $campaign->contributions()
            ->where('is_valid', true)
            ->with(['user', 'monetaryContribution', 'nonMonetaryContribution'])
            ->paginate(15, ['*'], 'contributions_page')->withQueryString();

        $raised = $campaign->raisedAmount();

        // US24 (R404 / R405): expose the authenticated user's follow state.
        $isFollowing = Auth::check() && Follow::query()
            ->where('user_id', Auth::id())
            ->where('campaign_id', $campaign->id)
            ->exists();

        // US22: expose which non-monetary supports the viewer already gave, so the
        // buttons start disabled instead of letting the same action be repeated.
        $viewerSupport = [
            'like' => $campaign->hasNonMonetaryFrom(Auth::id(), 'like'),
            'socialSupport' => $campaign->hasNonMonetaryFrom(Auth::id(), 'socialSupport'),
        ];

        $hasPendingReport = Auth::check() && Report::query()
            ->where('campaign_id', $campaign->id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        return view('pages.campaign', [
            'campaign' => $campaign,
            'raised' => $raised,
            'fundingPercentage' => $campaign->fundingPercentage($raised),
            'fundingPercentageCapped' => $campaign->fundingPercentageCapped($raised),
            'backersCount' => $campaign->backersCount(),
            'hasContributions' => $campaign->hasContributions(),
            'contributions' => $contributions,
            'comments' => $comments,
            'updates' => $updates,
            'media' => $media,
            'likesCount' => $campaign->nonMonetaryCount('like'),
            'socialSupportCount' => $campaign->nonMonetaryCount('socialSupport'),
            'canAcceptContributions' => $campaign->canAcceptContributions(),
            'viewerSupport' => $viewerSupport,
            'isFollowing' => $isFollowing,
            'followersCount' => Follow::query()->where('campaign_id', $campaign->id)->count(),
            'hasPendingReport' => $hasPendingReport,
            // US47: Stripe sends the user back here when the checkout is cancelled.
            'paymentCancelled' => $request->query('payment') === 'cancelled',
        ]);
    }

    /**
     * US32 (R303 / UI13): Show the edit campaign form to its creator.
     */
    public function edit(Campaign $campaign): View|RedirectResponse
    {
        Gate::authorize('update', $campaign);

        if ($campaign->status === 'suspended') {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'A suspended campaign cannot be edited.']);
        }

        $categories = Category::orderBy('name')->get();
        $hasContributions = $campaign->hasContributions();

        return view('pages.campaign_edit', [
            'campaign' => $campaign,
            'categories' => $categories,
            'hasContributions' => $hasContributions,
        ]);
    }

    /**
     * US32 (R304): Validate and update an existing campaign while enforcing ownership, deadline and goal rules.
     */
    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        if ($campaign->status === 'suspended') {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'A suspended campaign cannot be edited.']);
        }

        $hasContributions = $campaign->hasContributions();

        $fundingLocked = $hasContributions || $campaign->fundingPeriodEnded();
        if ($fundingLocked) {
            $goal = $request->input('goal');
            $goalChanged = $request->filled('goal')
                && (! is_numeric($goal) || round((float) $goal, 2) !== round((float) $campaign->goal, 2));
            $deadlineChanged = $request->filled('deadline') && ! in_array($request->input('deadline'), [
                $campaign->lastSupportDate(),
                $campaign->deadline?->format('Y-m-d\TH:i'), // Legacy datetime-local forms.
            ], true);

            if ($goalChanged || $deadlineChanged) {
                throw ValidationException::withMessages([
                    $goalChanged ? 'goal' : 'deadline' => $hasContributions
                        ? 'Goal and deadline cannot change after the first contribution.'
                        : 'Goal and deadline cannot change after the campaign ends.',
                ])->redirectTo(route('campaigns.edit', $campaign->id));
            }
        }

        $rules = [
            'title' => ['required', 'string', 'max:'.Campaign::MAX_TITLE_LENGTH],
            'description' => ['required', 'string', 'max:'.Campaign::MAX_DESCRIPTION_LENGTH],
            'category_id' => ['required', 'integer', 'exists:category,id'],
            'cover_image' => [...self::COVER_RULES, Rule::prohibitedIf($request->boolean('remove_cover'))],
            'remove_cover' => ['sometimes', 'boolean'],
        ];

        if (! $fundingLocked) {
            $rules['goal'] = ['required', 'numeric', 'gt:0', 'max:'.Campaign::MAX_GOAL];
            $rules['deadline'] = $this->deadlineRules();
        }

        $validated = $request->validate($rules, FormGuidance::messages() + ['deadline.after_or_equal' => 'Choose today or a later date.'], FormGuidance::attributes());

        $uploadedCover = null;
        $previousCover = null;
        try {
            DB::transaction(function () use ($campaign, $validated, $fundingLocked, &$uploadedCover, &$previousCover): void {
                $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
                Gate::authorize('update', $campaign);

                if ($campaign->status === 'suspended') {
                    throw ValidationException::withMessages(['status' => 'A suspended campaign cannot be edited.']);
                }

                DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);

                $campaign->title = $validated['title'];
                $campaign->description = $validated['description'];
                $campaign->category_id = $validated['category_id'];

                if (! $fundingLocked) {
                    if ($campaign->fundingPeriodEnded() || $campaign->hasContributions()) {
                        throw ValidationException::withMessages(['goal' => 'Funding is now locked. Reload the campaign before saving.']);
                    }
                    $campaign->goal = $validated['goal'];
                    $day = substr($validated['deadline'], 0, 10);
                    if ($day !== $campaign->lastSupportDate()) {
                        $campaign->deadline = Campaign::deadlineForDay($day);
                    }
                }

                if (isset($validated['cover_image']) || ($validated['remove_cover'] ?? false)) {
                    $previousCover = $campaign->cover_path;
                    if (isset($validated['cover_image'])) {
                        $uploadedCover = $this->storeCover($campaign, $validated['cover_image']);
                    }

                    $campaign->cover_path = $uploadedCover;
                }

                $campaign->save();
            });
        } catch (Throwable $exception) {
            if ($uploadedCover !== null) {
                Storage::disk('public')->delete($uploadedCover);
            }

            throw $exception;
        }

        if ($previousCover !== null) {
            Storage::disk('public')->delete($previousCover);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess('Campaign updated successfully.');
    }

    private function storeCover(Campaign $campaign, UploadedFile $image): string
    {
        $path = $image->store('campaigns/'.$campaign->id.'/covers', 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['cover_image' => 'The cover could not be uploaded. Please try again.']);
        }

        return $path;
    }

    /**
     * R307 (UI14): List all campaigns created by the authenticated owner (My Campaigns).
     */
    public function userCampaigns(User $user): View
    {
        // Access: USR, OWN (returns 403 if trying to view another user's campaign management list)
        Gate::authorize('viewOwn', [Campaign::class, $user]);

        $campaigns = Campaign::query()
            ->where(function ($query) use ($user): void {
                $query->where('campaign.user_id', $user->id)
                    ->orWhereHas('collaborators', fn ($sub) => $sub->where('users.id', $user->id));
            })
            ->community()
            ->select('campaign.*')
            ->with('category')
            ->withRaised()
            ->withCount(['updates', 'comments'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('pages.user_campaigns', [
            'owner' => $user,
            'campaigns' => $campaigns,
        ]);
    }

    /** Preserve campaign data even when there are no contributions yet. */
    public function archive(Campaign $campaign): RedirectResponse
    {
        return $this->removeCampaign($campaign, archiveOnly: true);
    }

    /** US33: the explicit removal action may delete an unfunded campaign. */
    public function destroy(Campaign $campaign): RedirectResponse
    {
        return $this->removeCampaign($campaign, archiveOnly: false);
    }

    private function removeCampaign(Campaign $campaign, bool $archiveOnly): RedirectResponse
    {
        Gate::authorize('delete', $campaign);

        // Payment settlement and moderation also lock this row. Decide what can
        // be removed only after observing their committed changes.
        $result = DB::transaction(function () use ($campaign, $archiveOnly): string {
            $locked = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
            Gate::authorize('delete', $locked);

            if (in_array($locked->status, ['archived', 'suspended'], true)) {
                return 'blocked';
            }

            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            DB::statement("SELECT set_config('app.is_admin', 'false', true)");

            if (! $archiveOnly && ! $locked->hasContributions()) {
                $locked->deleteWithDependents();

                return 'deleted';
            }

            $locked->status = 'archived';
            $locked->save();

            return 'archived';
        });

        if ($result === 'blocked') {
            return redirect()->route($archiveOnly ? 'users.campaigns' : 'campaigns.show',
                $archiveOnly ? Auth::id() : $campaign->id)
                ->withErrors(['status' => $archiveOnly
                    ? 'This campaign is already archived or suspended and cannot be archived.'
                    : 'Archived or suspended campaigns cannot be removed.']);
        }

        if ($result === 'deleted') {
            Storage::disk('public')->deleteDirectory('campaigns/'.$campaign->id);

            return redirect()->route('campaigns.index')->withSuccess('Campaign deleted successfully.');
        }

        return $archiveOnly
            ? redirect()->route('users.campaigns', Auth::id())->withSuccess('Campaign archived successfully.')
            : redirect()->route('campaigns.index')->withSuccess('Campaign archived because it has already received contributions.');
    }

    /**
     * US34 (R306): Validate and publish a progress update for a campaign, notifying its followers.
     */
    public function storeUpdate(Request $request, Campaign $campaign): RedirectResponse
    {
        // OWN: Only the active campaign creator can post progress updates
        Gate::authorize('postUpdate', $campaign);

        if (in_array($campaign->status, ['archived', 'suspended'], true)) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Updates cannot be posted to an archived or suspended campaign.']);
        }

        // Redirect explicitly to /campaigns/{id} on invalid input per R306 (302Error)
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:'.CampaignUpdate::MAX_TITLE_LENGTH],
            'content' => ['required', 'string', 'max:'.CampaignUpdate::MAX_CONTENT_LENGTH],
        ], FormGuidance::messages(), FormGuidance::attributes());

        if ($validator->fails()) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->with('campaign_panel', 'campaign-updates')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $followerIds = DB::transaction(function () use ($campaign, $validated) {
            CampaignUpdate::create([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'campaign_id' => $campaign->id,
            ]);

            return $campaign->follows()
                ->where('user_id', '!=', Auth::id())
                ->pluck('user_id');
        });

        // US48: notify followers after the commit. Each notification sends an
        // e-mail, so it cannot run while the transaction is open.
        foreach ($followerIds as $followerId) {
            NotificationDispatcher::dispatch('campaignUpdate', (int) $followerId, $campaign->id);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->with('campaign_panel', 'campaign-updates')
            ->withSuccess('Campaign update published successfully.');
    }

    /**
     * US31: List the backers and contributions for a campaign owned by the authenticated creator.
     */
    public function backers(Request $request, Campaign $campaign): View
    {
        Gate::authorize('viewBackers', $campaign);

        $rawType = (string) $request->query('type', '');
        $selectedType = in_array($rawType, ['monetary', 'non_monetary'], true) ? $rawType : null;

        $rawValidity = (string) $request->query('validity', '');
        $selectedValidity = in_array($rawValidity, ['valid', 'invalid'], true) ? $rawValidity : null;

        $campaign->load('category');

        $contributions = $campaign->contributions()
            ->with(['user', 'monetaryContribution', 'nonMonetaryContribution'])
            ->when($selectedType === 'monetary', fn ($query) => $query->whereHas('monetaryContribution'))
            ->when($selectedType === 'non_monetary', fn ($query) => $query->whereHas('nonMonetaryContribution'))
            ->when($selectedValidity === 'valid', fn ($query) => $query->where('is_valid', true))
            ->when($selectedValidity === 'invalid', fn ($query) => $query->where('is_valid', false))
            ->paginate(15)
            ->withQueryString();

        return view('pages.campaign_backers', [
            'campaign' => $campaign,
            'contributions' => $contributions,
            'selectedType' => $selectedType,
            'selectedValidity' => $selectedValidity,
            'raised' => $campaign->raisedAmount(),
            'monetaryBackersCount' => $campaign->backersCount(),
            'likesCount' => $campaign->nonMonetaryCount('like'),
            'socialSupportCount' => $campaign->nonMonetaryCount('socialSupport'),
        ]);
    }
}
