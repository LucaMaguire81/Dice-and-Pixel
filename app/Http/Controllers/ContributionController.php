<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\NonMonetaryContribution;
use App\Models\User;
use App\Services\StripeCheckoutService;
use App\Support\FormGuidance;
use App\Support\NotificationDispatcher;
use App\Support\StripeCheckoutOutcome;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ContributionController extends Controller
{
    public function __construct(private readonly StripeCheckoutService $stripeCheckout) {}

    /**
     * US27 / R406 / UI21 & US23: show the contributions made by the authenticated owner,
     * optionally filtered by public/anonymous visibility.
     */
    public function index(Request $request, User $user): View
    {
        // R406 (USR, OWN): another user's contribution history returns 403.
        Gate::authorize('viewOwn', [Contribution::class, $user]);

        $rawVisibility = (string) $request->query('visibility', '');
        $selectedVisibility = in_array($rawVisibility, ['public', 'anonymous'], true) ? $rawVisibility : null;

        $contributions = Contribution::query()
            ->where('user_id', $user->id)
            ->when($selectedVisibility === 'anonymous', fn ($query) => $query->where('is_anonymous', true))
            ->when($selectedVisibility === 'public', fn ($query) => $query->where('is_anonymous', false))
            ->with([
                'campaign.category',
                'monetaryContribution',
                'nonMonetaryContribution',
            ])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $anonymousCount = Contribution::query()
            ->where('user_id', $user->id)
            ->where('is_anonymous', true)
            ->count();

        $publicCount = Contribution::query()
            ->where('user_id', $user->id)
            ->where('is_anonymous', false)
            ->count();

        return view('pages.contributions', [
            'owner' => $user,
            'contributions' => $contributions,
            'selectedVisibility' => $selectedVisibility,
            'anonymousCount' => $anonymousCount,
            'publicCount' => $publicCount,
        ]);
    }

    /**
     * US36 (OWN): list all contributions received across the authenticated creator's campaigns.
     */
    public function creatorIndex(Request $request, User $user): View
    {
        Gate::authorize('viewOwnCampaignContributions', [Contribution::class, $user]);

        $validated = $request->validate([
            'campaign' => ['nullable', 'integer'],
        ]);

        // Only accept scalar query values: `?type[]=x` must fall back to "no filter"
        // instead of raising "Array to string conversion".
        $rawType = $request->query('type', '');
        $selectedType = is_string($rawType) && in_array($rawType, ['monetary', 'non_monetary'], true) ? $rawType : null;

        $rawValidity = $request->query('validity', '');
        $selectedValidity = is_string($rawValidity) && in_array($rawValidity, ['valid', 'invalid'], true) ? $rawValidity : null;

        $campaigns = $user->campaigns()
            ->withCount('contributions')
            ->orderBy('title')
            ->get();

        $selectedCampaignId = isset($validated['campaign']) ? (int) $validated['campaign'] : null;

        if ($selectedCampaignId !== null) {
            abort_unless($campaigns->contains('id', $selectedCampaignId), 404);
        }

        $scopedCampaignIds = $selectedCampaignId !== null
            ? [$selectedCampaignId]
            : $campaigns->pluck('id')->all();

        if ($scopedCampaignIds === []) {
            $validRaised = 0.0;
            $validMonetaryCount = 0;
            $validNonMonetaryCount = 0;
            $invalidCount = 0;
        } else {
            // The summary cards follow the same type/validity filters as the list,
            // so "Valid raised" and the rows below never disagree.
            $scoped = function () use ($scopedCampaignIds, $selectedType, $selectedValidity) {
                $query = DB::table('contribution')->whereIn('contribution.campaign_id', $scopedCampaignIds);

                if ($selectedType === 'monetary') {
                    $query->whereExists(fn ($sub) => $sub->selectRaw('1')
                        ->from('monetary_contribution')
                        ->whereColumn('monetary_contribution.id', 'contribution.id'));
                } elseif ($selectedType === 'non_monetary') {
                    $query->whereExists(fn ($sub) => $sub->selectRaw('1')
                        ->from('non_monetary_contribution')
                        ->whereColumn('non_monetary_contribution.id', 'contribution.id'));
                }

                if ($selectedValidity === 'valid') {
                    $query->where('contribution.is_valid', true);
                } elseif ($selectedValidity === 'invalid') {
                    $query->where('contribution.is_valid', false);
                }

                return $query;
            };

            $validRaised = (float) $scoped()
                ->where('contribution.is_valid', true)
                ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
                ->sum('monetary_contribution.amount');

            $validMonetaryCount = (int) $scoped()
                ->where('contribution.is_valid', true)
                ->whereExists(fn ($sub) => $sub->selectRaw('1')
                    ->from('monetary_contribution')
                    ->whereColumn('monetary_contribution.id', 'contribution.id'))
                ->count();

            $validNonMonetaryCount = (int) $scoped()
                ->where('contribution.is_valid', true)
                ->whereExists(fn ($sub) => $sub->selectRaw('1')
                    ->from('non_monetary_contribution')
                    ->whereColumn('non_monetary_contribution.id', 'contribution.id'))
                ->count();

            $invalidCount = (int) $scoped()->where('contribution.is_valid', false)->count();
        }

        $contributions = Contribution::query()
            ->whereHas('campaign', fn ($query) => $query->where('user_id', $user->id))
            ->when($selectedCampaignId !== null, fn ($query) => $query->where('campaign_id', $selectedCampaignId))
            ->when($selectedType === 'monetary', fn ($query) => $query->whereHas('monetaryContribution'))
            ->when($selectedType === 'non_monetary', fn ($query) => $query->whereHas('nonMonetaryContribution'))
            ->when($selectedValidity === 'valid', fn ($query) => $query->where('is_valid', true))
            ->when($selectedValidity === 'invalid', fn ($query) => $query->where('is_valid', false))
            ->with(['campaign.category', 'user', 'monetaryContribution', 'nonMonetaryContribution'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.campaign_contributions', [
            'owner' => $user,
            'campaigns' => $campaigns,
            'contributions' => $contributions,
            'selectedCampaignId' => $selectedCampaignId,
            'selectedType' => $selectedType,
            'selectedValidity' => $selectedValidity,
            'validRaised' => $validRaised,
            'validMonetaryCount' => $validMonetaryCount,
            'validNonMonetaryCount' => $validNonMonetaryCount,
            'invalidCount' => $invalidCount,
        ]);
    }

    /**
     * US23: toggle whether the owner's identity is publicly visible or anonymous for a contribution.
     */
    public function toggleVisibility(Request $request, Contribution $contribution): RedirectResponse
    {
        Gate::authorize('updateVisibility', $contribution);

        if (! $contribution->is_valid) {
            return redirect()
                ->route('users.contributions', Auth::id())
                ->withErrors(['visibility' => 'Visibility cannot be changed on an invalidated contribution.']);
        }

        // Forms post the wanted state, so a double submit or a stale page cannot
        // move the flag the wrong way. Requests without it keep the old flip.
        $requested = $request->input('visibility');
        $isAnonymous = is_string($requested) && in_array($requested, ['public', 'anonymous'], true)
            ? $requested === 'anonymous'
            : ! (bool) $contribution->is_anonymous;

        $contribution->is_anonymous = $isAnonymous;
        $contribution->save();

        $message = $contribution->is_anonymous
            ? 'Contribution visibility updated to Anonymous. Your identity is now hidden publicly.'
            : 'Contribution visibility updated to Public. Your name is now visible on the campaign page.';

        return redirect()
            ->back(fallback: route('users.contributions', Auth::id()))
            ->withSuccess($message);
    }

    public function storePlatformDonation(Request $request): RedirectResponse
    {
        $campaign = Campaign::officialPlatformCampaign();
        abort_if($campaign === null, 404);

        return $this->storeMonetary($request, $campaign);
    }

    /**
     * US22 / R401 + US47: start a Stripe Checkout session for a monetary
     * contribution. Nothing is recorded yet: the browser is sent to Stripe and
     * the contribution is created by `complete` (or by the webhook) once the
     * payment is confirmed.
     */
    public function storeMonetary(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('create', [Contribution::class, $campaign]);

        $isPlatform = $campaign->isOfficialPlatform();
        $destination = $isPlatform
            ? redirect()->route('platform.support')
            : redirect()->route('campaigns.show', $campaign->id);

        if (! $campaign->canAcceptContributions()) {
            return $destination->withErrors([
                $isPlatform ? 'donation' : 'contribution' => $isPlatform
                    ? 'The official platform support campaign is not currently accepting donations.'
                    : 'Contributions can only be made to active campaigns before their deadline.',
            ]);
        }

        $validator = Validator::make($request->all(), [
            'amount' => [
                'required', 'numeric', 'gt:0', 'max:'.Contribution::MAX_MONETARY_AMOUNT,
                ...($isPlatform ? ['min:'.Contribution::MIN_PLATFORM_DONATION_AMOUNT, 'decimal:0,2'] : []),
            ],
            'is_anonymous' => ['nullable', 'boolean'],
        ], FormGuidance::messages(), FormGuidance::attributes());

        if ($validator->fails()) {
            return $destination->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $amountCents = (int) round((float) $validated['amount'] * 100);

        try {
            $checkoutUrl = $this->stripeCheckout->createSession(
                $campaign,
                $request->user(),
                $amountCents,
                $request->boolean('is_anonymous'),
            );
        } catch (\Throwable $exception) {
            report($exception);

            return $destination
                ->withErrors(['contribution' => 'The payment could not be started. Please try again in a moment.'])
                ->withInput();
        }

        // 303 so the browser follows the redirect with a GET to Stripe.
        return redirect()->away($checkoutUrl, 303);
    }

    /**
     * US47: the browser returns here after paying on Stripe. The session is
     * re-read from Stripe (never trusted from the query string) and only the
     * user and campaign that started it may record the contribution.
     */
    public function complete(Request $request, int $campaign): RedirectResponse
    {
        $campaignModel = Campaign::find($campaign);
        $destination = match (true) {
            $campaignModel?->isOfficialPlatform() => redirect()->route('platform.support'),
            $campaignModel !== null && Gate::allows('view', $campaignModel) => redirect()->route('campaigns.show', $campaign),
            default => redirect()->route('campaigns.index'),
        };

        $validator = Validator::make($request->query(), [
            'session_id' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $destination
                ->withErrors(['contribution' => 'The payment session is missing.']);
        }

        try {
            $session = $this->stripeCheckout->retrieveSession((string) $request->query('session_id'));
        } catch (\Throwable $exception) {
            report($exception);

            return $destination
                ->withErrors(['contribution' => 'We could not verify this payment. If you were charged, please contact the team.']);
        }

        // The session must belong to this campaign and to the signed-in user.
        abort_unless($session->campaignId === $campaign, 404);
        abort_unless($session->userId === $request->user()->id, 403);

        try {
            $outcome = $this->stripeCheckout->settle($session);
        } catch (\Throwable $exception) {
            report($exception);

            return $destination->withErrors([
                'contribution' => 'We could not confirm the result of your payment. Please contact the team if the charge remains.',
            ]);
        }

        if ($outcome === null) {
            return $destination->withErrors(['contribution' => 'The payment has not been completed.']);
        }

        if ($campaignModel && ! $campaignModel->isOfficialPlatform()
            && in_array($outcome, [StripeCheckoutOutcome::Recorded, StripeCheckoutOutcome::AlreadyRecorded], true)) {
            $destination->with('campaign_panel', 'campaign-contribution-panel');
        }

        return $destination->withSuccess(match ($outcome) {
            StripeCheckoutOutcome::Recorded => 'Thank you! Your monetary contribution has been recorded.',
            StripeCheckoutOutcome::AlreadyRecorded => 'This payment has already been recorded.',
            StripeCheckoutOutcome::RefundRequested => 'Your contribution could not be accepted. A refund was requested.',
        });
    }

    /**
     * US22 / R402: process a non-monetary contribution (like or socialSupport).
     */
    public function storeNonMonetary(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', [Contribution::class, $campaign]);

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:like,socialSupport'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], FormGuidance::messages(), FormGuidance::attributes());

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
        $type = (string) $validated['type'];
        $isAnonymous = $request->boolean('is_anonymous');

        // Toggle: a user who already gave this support retracts it by sending the
        // same action again. The campaign row is locked so two clicks cannot both
        // insert (or both delete) the same support.
        $result = DB::transaction(function () use ($campaign, $type, $isAnonymous): array {
            // Only meaningful at the start of the outermost transaction:
            // nested callers (and the test harness) already opened one.
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            }

            $campaign = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
            Gate::authorize('create', [Contribution::class, $campaign]);

            $existing = Contribution::query()
                ->where('campaign_id', $campaign->id)
                ->where('user_id', Auth::id())
                ->whereHas('nonMonetaryContribution', fn ($query) => $query->where('type', $type))
                ->first();

            if ($existing !== null) {
                // non_monetary_contribution is removed by ON DELETE CASCADE.
                $existing->delete();

                return ['status' => 'removed', 'contribution' => null];
            }

            // New supports require an open campaign; retracting one never does.
            if (! $campaign->canAcceptContributions()) {
                return ['status' => 'closed', 'contribution' => null];
            }

            $contribution = Contribution::create([
                'date' => now(),
                'is_anonymous' => $isAnonymous,
                'is_valid' => true,
                'user_id' => Auth::id(),
                'campaign_id' => $campaign->id,
            ]);

            NonMonetaryContribution::create([
                'id' => $contribution->id,
                'type' => $type,
            ]);

            return ['status' => 'created', 'contribution' => $contribution];
        });

        // US48: notify the creator after the commit, because the notification
        // sends an e-mail and mail inside an open transaction stalls the
        // database connection.
        if ($result['status'] === 'created') {
            NotificationDispatcher::dispatch('contribution', (int) $campaign->user_id, $campaign->id);
        }

        if ($result['status'] === 'closed') {
            $message = 'Contributions can only be made to active campaigns before their deadline.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['contribution' => [$message]],
                ], 422);
            }

            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['contribution' => $message]);
        }

        $removed = $result['status'] === 'removed';
        $message = match (true) {
            $removed && $type === 'like' => 'Your like has been removed.',
            $removed => 'Your social support has been removed.',
            default => 'Thank you! Your support has been recorded.',
        };

        if ($request->expectsJson()) {
            $payload = [
                'message' => $message,
                'supported' => ! $removed,
                'counts' => $this->supportCounts($campaign),
            ];

            if (! $removed) {
                $payload['contribution'] = $this->toPayload(
                    $result['contribution']->load(['user', 'monetaryContribution', 'nonMonetaryContribution'])
                );
            }

            return response()->json($payload, $removed ? 200 : 201);
        }

        return redirect()
            ->route('campaigns.show', $campaign->id)
            ->withSuccess($message);
    }

    /**
     * US22 / R408: return valid contributions for a campaign as JSON.
     */
    public function apiIndex(int $campaignId): JsonResponse
    {
        $campaign = Campaign::find($campaignId);

        if (! $campaign) {
            return response()->json(['message' => 'Campaign not found.'], 404);
        }

        $isPublic = in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true);
        if (! $isPublic && Auth::id() !== $campaign->user_id) {
            return response()->json(['message' => 'Campaign not found.'], 404);
        }

        $contributions = $campaign->contributions()
            ->where('is_valid', true)
            ->with(['user', 'monetaryContribution', 'nonMonetaryContribution'])
            ->get();

        return response()->json(
            $contributions->map(fn (Contribution $contribution): array => $this->toPayload($contribution))->values(),
            200
        );
    }

    /**
     * Counts shared by the AJAX toggle response.
     *
     * @return array{likes: int, social_support: int, contributions: int}
     */
    private function supportCounts(Campaign $campaign): array
    {
        return [
            'likes' => $campaign->nonMonetaryCount('like'),
            'social_support' => $campaign->nonMonetaryCount('socialSupport'),
            'contributions' => $campaign->contributions()->where('is_valid', true)->count(),
        ];
    }

    /**
     * JSON representation shared by the read API and the AJAX store response.
     *
     * @return array<string, mixed>
     */
    private function toPayload(Contribution $contribution): array
    {
        $item = [
            'id' => $contribution->id,
            'date' => $contribution->date?->toIso8601String(),
            'is_anonymous' => (bool) $contribution->is_anonymous,
        ];

        if ($contribution->isMonetary()) {
            $item['amount'] = (float) $contribution->monetaryContribution->amount;
        } else {
            $item['type'] = $contribution->nonMonetaryContribution?->type;
        }

        if (! $contribution->is_anonymous && $contribution->user) {
            $item['user'] = [
                'id' => $contribution->user->id,
                'name' => $contribution->user->name,
            ];
        }

        return $item;
    }
}
