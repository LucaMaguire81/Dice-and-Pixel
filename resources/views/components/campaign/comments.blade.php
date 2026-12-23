{{--
    US25 / R403: the campaign comments list with the comment form.
--}}
@props(['campaign', 'comments' => null, 'panelId' => 'campaign-comments'])
@php($comments = $comments ?? $campaign->comments)

{{-- US25 (R403): Campaign comments with author, date and escaped content --}}
<section @if($panelId) id="{{ $panelId }}" @endif class="dp-section dp-conversation" aria-labelledby="campaign-comments-title">
    <h2 id="campaign-comments-title" class="dp-section-title">
        Comments (<span id="comments-count">{{ $comments instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $comments->total() : $comments->count() }}</span>)
    </h2>

    @auth
        @can('create', [App\Models\Comment::class, $campaign])
            <article class="dp-comment-composer mb-4">
                <h3 class="h5 mb-3"><i class="bi bi-chat-left-text me-2 text-primary"></i>Leave a Comment</h3>

                <form
                    id="comment-form"
                    method="POST"
                    action="{{ route('campaigns.comments.store', $campaign->id) }}"
                    data-comments-api-url="{{ route('api.campaigns.comments', $campaign->id) }}"
                    data-guided-form
                    novalidate
                >
                    <x-csrf />

                    <x-form.field
                        name="content"
                        as="textarea"
                        id="comment-content"
                        label="Comment"
                        placeholder="Share your thoughts about this campaign..."
                        help="Maximum {{ \App\Models\Comment::MAX_CONTENT_LENGTH }} characters. Be respectful and stay on topic."
                        rows="3"
                        maxlength="{{ \App\Models\Comment::MAX_CONTENT_LENGTH }}"
                        data-char-counter="comment-char-count"
                        described-by="comment-char-count"
                        required
                    />
                    <div id="comment-errors" class="invalid-feedback d-block" role="alert" hidden></div>
                    <div class="d-flex justify-content-end mt-1">
                        <span id="comment-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('content', '')) }} / {{ \App\Models\Comment::MAX_CONTENT_LENGTH }}</span>
                    </div>

                    <button type="submit" class="btn btn-dp-primary">
                        <i class="bi bi-send me-1"></i>Post Comment
                    </button>
                </form>
            </article>
        @endcan
    @else
        @if (in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true))
            <div class="alert alert-info" role="note">
                <a href="{{ route('login') }}">Sign in</a> to join the conversation.
            </div>
        @endif
    @endauth
    <div id="comments-container">
        @if ($comments->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-chat-dots fs-3 d-block mb-2"></i>
                <p class="mb-0">No comments yet. Start the conversation!</p>
            </div>
        @else
            <div class="mb-4">
                @foreach ($comments as $comment)
                    <article class="dp-update-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                            <strong><i class="bi bi-person-circle me-1"></i>{{ $comment->author?->name ?? 'Unknown user' }}</strong>
                            <span class="dp-meta">{{ $comment->date?->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="dp-comment-content mb-0">{{ $comment->content }}</p>
                    </article>
                @endforeach
            </div>
        @endif
        @if ($comments instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            {{ $comments->fragment('campaign-comments')->links() }}
        @endif
    </div>

</section>
