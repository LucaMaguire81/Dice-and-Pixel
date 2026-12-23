@extends('layouts.app')

@section('title', 'Comments on my campaigns | ' . config('app.name'))

@section('content')
{{-- US37: comments posted on the authenticated creator's campaigns --}}
<section id="creator-comments">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Comments on my campaigns</h1>
            <p class="dp-lead mb-0">
                Read what the community is saying about your projects and reply on the campaign page.
            </p>
        </div>

    </header>
    <x-creator-navigation />

    <p class="dp-meta">
        <span class="fw-semibold">{{ $totalComments }}</span>
        {{ $totalComments === 1 ? 'comment' : 'comments' }}
        across <span class="fw-semibold">{{ $campaigns->count() }}</span>
        {{ $campaigns->count() === 1 ? 'campaign' : 'campaigns' }}.
    </p>

    @if ($campaigns->isNotEmpty())
        <form
            method="GET"
            action="{{ route('users.comments', $owner->id) }}"
            class="dp-search-form mb-4"
            role="search"
            data-ajax-filter-form
            data-ajax-filter-target="creator-comments-results"
        >
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-lg-4">
                    <label for="comments-campaign" class="form-label">Campaign</label>
                    <select id="comments-campaign" name="campaign" class="form-select">
                        <option value="">All my campaigns</option>
                        @foreach ($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" @selected($selectedCampaignId === $campaign->id)>
                                {{ $campaign->title }} ({{ $campaign->comments_count }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Only comments on your own campaigns are listed.</div>
                </div>
                <div class="col-12 col-md-6 col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-dp-primary">Show comments</button>
                    <a
                        class="btn btn-outline-secondary {{ $selectedCampaignId !== null ? '' : 'd-none' }}"
                        href="{{ route('users.comments', $owner->id) }}"
                        data-ajax-filter-reset
                    >
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    @endif

    <div id="creator-comments-results" aria-live="polite">

    @if ($comments->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-chat-dots fs-3 d-block mb-2"></i>
            @if ($selectedCampaignId !== null)
                <p class="mb-2">This campaign has not received any comments yet.</p>
            @else
                <p class="mb-2">Your campaigns have not received any comments yet.</p>
            @endif
            <a class="btn btn-outline-dp btn-sm" href="{{ route('campaigns.index') }}">Browse the campaigns</a>
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Campaign</th>
                            <th scope="col">Comment</th>
                            <th scope="col">Author</th>
                            <th scope="col">Posted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comments as $comment)
                            <tr>
                                <td>
                                    @if ($comment->campaign)
                                        <a
                                            class="fw-semibold"
                                            href="{{ route('campaigns.show', $comment->campaign_id) }}#campaign-comments"
                                        >{{ $comment->campaign->title }}</a>
                                        <div class="dp-meta">
                                            {{ $comment->campaign->category?->name ?? 'No category' }}
                                            · {{ ucfirst($comment->campaign->status) }}
                                        </div>
                                    @else
                                        <span class="text-secondary">Deleted campaign</span>
                                    @endif
                                </td>
                                <td class="dp-comment-content">{{ $comment->content }}</td>
                                <td>
                                    @if ($comment->author)
                                        <a href="{{ route('users.show', $comment->author->id) }}">
                                            {{ $comment->author->name }}
                                        </a>
                                    @else
                                        <span class="text-secondary">Deleted user</span>
                                    @endif
                                </td>
                                <td>
                                    <time datetime="{{ $comment->date?->toIso8601String() }}">
                                        {{ $comment->date?->format('Y-m-d H:i') }}
                                    </time>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $comments->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
