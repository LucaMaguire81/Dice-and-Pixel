<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Comment;
use App\Models\User;
use App\Support\FormGuidance;
use App\Support\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CommentController extends Controller
{
    /**
     * US37: list every comment posted on campaigns owned by the authenticated
     * creator, optionally filtered by one of their campaigns.
     */
    public function creatorIndex(Request $request, User $user): View
    {
        Gate::authorize('viewOwnCampaignComments', [Comment::class, $user]);

        $validated = $request->validate([
            'campaign' => ['nullable', 'integer'],
        ]);

        $campaigns = $user->campaigns()
            ->withCount('comments')
            ->orderBy('title')
            ->get();

        $selectedCampaignId = isset($validated['campaign']) ? (int) $validated['campaign'] : null;

        // A creator can only filter by their own campaigns; anything else is a
        // missing resource rather than a permission problem.
        if ($selectedCampaignId !== null) {
            abort_unless($campaigns->contains('id', $selectedCampaignId), 404);
        }

        $comments = Comment::query()
            ->whereHas('campaign', fn ($query) => $query->where('user_id', $user->id))
            ->when($selectedCampaignId !== null, fn ($query) => $query->where('campaign_id', $selectedCampaignId))
            ->with(['campaign.category', 'author'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.campaign_comments', [
            'owner' => $user,
            'comments' => $comments,
            'campaigns' => $campaigns,
            'selectedCampaignId' => $selectedCampaignId,
            'totalComments' => $campaigns->sum('comments_count'),
        ]);
    }

    /**
     * US25 / R403: post a comment on a publicly visible campaign.
     */
    public function store(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', [Comment::class, $campaign]);

        $validator = Validator::make($request->all(), [
            'content' => ['required', 'string', 'max:'.Comment::MAX_CONTENT_LENGTH],
        ], FormGuidance::messages(), FormGuidance::attributes());

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $redirectUrl = $campaign->isOfficialPlatform()
                ? route('platform.support').'#campaign-comments'
                : route('campaigns.show', $campaign->id);

            return redirect($redirectUrl)
                ->with('campaign_panel', 'campaign-comments')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $comment = DB::transaction(function () use ($campaign, $validated): Comment {
            return Comment::create([
                'content' => $validated['content'],
                'date' => now(),
                'campaign_id' => $campaign->id,
                'user_id' => Auth::id(),
            ]);
        });

        // US48: the notification e-mail is sent after the commit, so the
        // database connection is never idle inside an open transaction.
        if (Auth::id() !== $campaign->user_id) {
            NotificationDispatcher::dispatch('comment', (int) $campaign->user_id, $campaign->id);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your comment has been posted.',
                'comment' => $this->toPayload($comment->load('author')),
                'comments_count' => $campaign->comments()->count(),
            ], 201);
        }

        $redirectUrl = $campaign->isOfficialPlatform()
            ? route('platform.support').'#campaign-comments'
            : route('campaigns.show', $campaign->id);

        return redirect($redirectUrl)
            ->with('campaign_panel', 'campaign-comments')
            ->withSuccess('Your comment has been posted.');
    }

    /**
     * US25 / R409: return campaign comments as JSON. Archived and suspended
     * campaigns are only visible to their owner; everyone else gets a 404.
     */
    public function apiIndex(Campaign $campaign): JsonResponse
    {
        $isPublic = in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true);

        if (! $isPublic && Auth::id() !== $campaign->user_id) {
            return response()->json(['message' => 'Campaign not found.'], 404);
        }

        $comments = $campaign->comments()
            ->with('author')
            ->get();

        return response()->json(
            $comments->map(fn (Comment $comment): array => $this->toPayload($comment))->values(),
            200
        );
    }

    /**
     * JSON representation shared by the read API and the AJAX store response.
     *
     * @return array<string, mixed>
     */
    private function toPayload(Comment $comment): array
    {
        return [
            'id' => $comment->id,
            'content' => $comment->content,
            'date' => $comment->date?->toIso8601String(),
            'author' => $comment->author ? [
                'id' => $comment->author->id,
                'name' => $comment->author->name,
            ] : null,
        ];
    }
}
