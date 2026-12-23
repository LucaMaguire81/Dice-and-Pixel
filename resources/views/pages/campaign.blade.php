@extends('layouts.app')

@section('title', $campaign->title . ' | ' . config('app.name'))

@section('content')
{{-- R203 / UI12: Campaign Details + US34 (R306): Updates & Post Update Form --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
        @if ($campaign->category)
            <li class="breadcrumb-item">
                <a href="{{ route('campaigns.index', ['category' => $campaign->category_id]) }}">{{ $campaign->category->name }}</a>
            </li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $campaign->title }}</li>
    </ol>
</nav>

@php
    $showSupport = $canAcceptContributions && (Auth::guest() || Auth::user()->can('create', [App\Models\Contribution::class, $campaign]));
    $canManageMedia = ! in_array($campaign->status, ['archived', 'suspended'], true)
        && Auth::user()?->can('manage', [App\Models\Media::class, $campaign]);
    $supportFeedback = $paymentCancelled || $errors->hasAny(['amount', 'contribution', 'type', 'is_anonymous']);
    $initialPanel = $showSupport && $supportFeedback ? 'campaign-support-panel' : session('campaign_panel', 'campaign-overview');
@endphp

<article id="campaign-details">
    <x-form.summary title="Something needs your attention. Check the highlighted fields below." />

    <header class="dp-campaign-header mb-3">
        <div class="dp-campaign-summary">
        <div>
        @if ($coverUrl = $campaign->coverUrl())
            <img class="dp-campaign-cover dp-campaign-cover-hero mb-3" src="{{ $coverUrl }}" alt="">
        @endif
        @if ($campaign->isOfficialPlatform())
            <div class="mb-2">
                <span class="dp-badge dp-badge-official">
                    <i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Official Platform Campaign
                </span>
            </div>
        @endif
        <h1 class="mb-2">{{ $campaign->title }}</h1>

        {{-- US17: Funding progress bar with accessible percentage --}}
        <div class="dp-funding-progress mt-4">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                <span>
                    <strong>{{ number_format($raised, 2) }} EUR</strong> raised of
                    {{ number_format((float) $campaign->goal, 2) }} EUR
                </span>
                <span class="dp-progress-label">{{ number_format($fundingPercentage, 1) }}% funded</span>
            </div>
            <div
                class="progress dp-progress mt-2"
                role="progressbar"
                aria-label="Funding progress for {{ $campaign->title }}"
                aria-valuenow="{{ $fundingPercentageCapped }}"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="progress-bar" style="width: {{ $fundingPercentageCapped }}%"></div>
            </div>
        </div>

        <div class="dp-stat-grid dp-summary-stats">
            <div class="dp-stat">
                <span id="campaign-backers-count" class="dp-stat-value">{{ $backersCount }}</span>
                <span class="dp-stat-label">{{ $backersCount === 1 ? 'Supporter' : 'Supporters' }}</span>
            </div>
            <div class="dp-stat">
                <span id="campaign-likes-count" class="dp-stat-value">{{ $likesCount }}</span>
                <span id="campaign-likes-label" class="dp-stat-label">{{ $likesCount === 1 ? 'Like' : 'Likes' }}</span>
            </div>
            <div class="dp-stat">
                <span id="campaign-social-support-count" class="dp-stat-value">{{ $socialSupportCount }}</span>
                <span id="campaign-social-support-label" class="dp-stat-label">{{ $socialSupportCount === 1 ? 'Social support' : 'Social supports' }}</span>
            </div>
        </div>

        @if ($showSupport)
            <a class="btn btn-dp-primary mt-3" href="#campaign-support">Support this campaign</a>
        @elseif (! $canAcceptContributions)
            <p class="dp-meta mt-3">This campaign is not currently accepting contributions.</p>
        @elseif ($campaign->isManagedBy(Auth::user()))
            <p class="dp-meta mt-3">You cannot contribute to a campaign you manage.</p>
        @endif

        {{-- US24 (R404 / R405): follow or unfollow this campaign --}}
        <div
            id="campaign-follow-actions"
            class="d-flex flex-wrap align-items-center gap-3 mt-4"
            data-follow-url="{{ route('campaigns.follow', $campaign->id) }}"
            data-unfollow-url="{{ route('campaigns.unfollow', $campaign->id) }}"
            data-following="{{ $isFollowing ? 'true' : 'false' }}"
        >
            <span id="campaign-followers" class="dp-meta mb-0">
                <i class="bi bi-bookmark-heart me-1"></i>
                {{ $followersCount }} {{ $followersCount === 1 ? 'follower' : 'followers' }}
            </span>

            @auth
                @can('follow', [App\Models\Follow::class, $campaign])
                    @if ($isFollowing)
                        <form method="POST" action="{{ route('campaigns.unfollow', $campaign->id) }}" class="js-follow-form">
                            <x-csrf />
                            <button type="submit" class="btn btn-outline-dp">
                                <i class="bi bi-bookmark-dash me-1"></i>Unfollow campaign
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('campaigns.follow', $campaign->id) }}" class="js-follow-form">
                            <x-csrf />
                            <button type="submit" class="btn btn-dp-primary">
                                <i class="bi bi-bookmark-plus me-1"></i>Follow campaign
                            </button>
                        </form>
                    @endif
                @endcan
            @else
                <a class="btn btn-outline-dp" href="{{ route('login') }}">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Sign in to follow
                </a>
            @endauth

            <span id="follow-feedback" class="dp-meta mb-0" role="status" aria-live="polite"></span>
        </div>

        </div>
        {{-- US17: Compact campaign metadata with linked creator and category --}}
    <section id="campaign-metadata" class="dp-detail-box" aria-labelledby="campaign-metadata-title">
        <h2 id="campaign-metadata-title" class="h5">Campaign details</h2>

        <dl class="row dp-meta mb-0">
            <dt class="col-4">Status</dt>
            <dd class="col-8">
                <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
            </dd>

            @if ($campaign->category)
                <dt class="col-4">Category</dt>
                <dd class="col-8">
                    <a href="{{ route('campaigns.index', ['category' => $campaign->category_id]) }}">
                        <i class="bi bi-tag me-1"></i>{{ $campaign->category->name }}
                    </a>
                </dd>
            @endif

            @if ($campaign->creator)
                <dt class="col-4">Creator</dt>
                <dd class="col-8">
                    <a href="{{ route('users.show', $campaign->creator->id) }}">
                        <i class="bi bi-person me-1"></i>{{ $campaign->creator->name }}
                    </a>
                </dd>
            @endif

            @if ($campaign->collaborators->isNotEmpty())
                <dt class="col-4">Collaborators</dt>
                <dd class="col-8">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($campaign->collaborators as $collaborator)
                            <a class="badge text-bg-light text-decoration-none border" href="{{ route('users.show', $collaborator->id) }}">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>{{ $collaborator->name }}
                            </a>
                        @endforeach
                    </div>
                </dd>
            @endif

            <dt class="col-4">Deadline</dt>
            <dd class="col-8">{{ $campaign->deadlineLabel() }}</dd>

            <dt class="col-4">Opening fee</dt>
            <dd class="col-8">
                {{ $campaign->is_opening_fee_paid ? 'Paid' : 'Pending' }}
                ({{ number_format($campaign->openingFeeAmount(), 2) }} EUR)
                @if (! $campaign->is_opening_fee_paid && $campaign->status !== 'suspended')
                    @can('payOpeningFee', $campaign)
                        <a class="btn btn-sm btn-dp-primary ms-2" href="{{ route('campaigns.openingFee.show', $campaign->id) }}">
                            Pay Opening Fee
                        </a>
                    @endcan
                @endif
            </dd>
        </dl>
    </section>
        </div>
    </header>

    <nav class="dp-detail-tabs nav nav-pills flex-wrap gap-2 mb-3" aria-label="Campaign sections" data-campaign-tabs
         data-initial-panel="{{ $initialPanel }}">
        <a class="nav-link" href="#campaign-overview">Overview</a>
        @if ($showSupport)
            <a class="nav-link" href="#campaign-support-panel">Support</a>
        @endif
        <a class="nav-link" href="#campaign-comments">Comments <span data-tab-comment-count>({{ $comments->total() }})</span></a>
        <a class="nav-link" href="#campaign-updates">Updates ({{ $updates->total() }})</a>
        <a class="nav-link" href="#campaign-media-panel">Gallery ({{ $media->total() }})</a>
        <a class="nav-link" href="#campaign-contribution-panel">Contributions <span data-tab-contribution-count>({{ $contributions->total() }})</span></a>
    </nav>
    <div id="campaign-overview" data-campaign-panel>
        <h2 class="h5">About this campaign</h2>
        <p class="dp-pre-wrap">{{ $campaign->description }}</p>
    </div>
    @if ($showSupport)
        <div id="campaign-support-panel" data-campaign-panel>
            <x-campaign.contributions
                :campaign="$campaign"
                :can-accept-contributions="$canAcceptContributions"
                :contributions="$contributions" :show-list="false"
                :viewer-support="$viewerSupport"
                :payment-cancelled="$paymentCancelled"
            />
        </div>
    @endif
    <div id="campaign-comments" data-campaign-panel>
        <x-campaign.comments :campaign="$campaign" :comments="$comments" :panel-id="false" />
    </div>
    <div id="campaign-updates" data-campaign-panel>
        <x-campaign.updates :campaign="$campaign" :updates="$updates" :panel-id="false" />
    </div>
    <div id="campaign-media-panel" data-campaign-panel>
    {{-- US35: Campaign media gallery (images, videos, and downloadable files) --}}
    @if ($media->isNotEmpty() || $canManageMedia)
        <section id="campaign-media" class="dp-section" aria-labelledby="campaign-media-title">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 id="campaign-media-title" class="dp-section-title mb-0">
                    Media Gallery ({{ $media->total() }})
                </h2>
                @if ($canManageMedia)
                    <a class="btn btn-sm btn-outline-dp" href="{{ route('campaigns.media.index', $campaign->id) }}">
                        <i class="bi bi-images me-1" aria-hidden="true"></i>Manage Media
                    </a>
                @endif
            </div>

            @if ($media->isEmpty())
                <div class="dp-empty">
                    <i class="bi bi-images fs-3 d-block mb-2" aria-hidden="true"></i>
                    <p class="mb-0">No media items added yet. Use Manage Media to upload screenshots, videos, or files.</p>
                </div>
            @else
                <div class="dp-media-grid">
                    @foreach ($media as $item)
                        <x-media-card :item="$item" :campaign="$campaign" />
                    @endforeach
                </div>
                {{ $media->fragment('campaign-media-panel')->links() }}
            @endif
        </section>
    @else
        <div class="dp-empty">No media items added yet.</div>
    @endif
    </div>
    <div id="campaign-contribution-panel" data-campaign-panel>
        <x-campaign.contribution-list :contributions="$contributions" />
    </div>

    @can('delete', $campaign)
        @if (! in_array($campaign->status, ['archived', 'suspended'], true))
            <details class="dp-section">
                <summary class="mb-2">{{ $hasContributions ? 'Archive Campaign' : 'Delete Campaign' }}</summary>
                {{-- US33 (R305): Show whether removal will archive or permanently delete --}}
                <div class="alert alert-warning" role="note">
                    @if ($hasContributions)
                        This campaign has received contributions. Removing it will archive it so it is hidden from the platform while preserving contribution records.
                    @else
                        This campaign has no contributions yet. Removing it will permanently delete it.
                    @endif
                </div>
                <form
                    method="POST"
                    action="{{ route('campaigns.destroy', $campaign->id) }}"
                    data-confirm-title="{{ $hasContributions ? 'Archive campaign?' : 'Delete campaign?' }}"
                    data-confirm-message="{{ $hasContributions ? 'This campaign will be hidden from the public and cannot be unarchived by its creator. Contribution records will be preserved.' : 'This campaign will be permanently deleted. This action cannot be undone.' }}"
                    data-confirm-button="{{ $hasContributions ? 'Archive Campaign' : 'Delete Campaign' }}"
                >
                    <x-csrf />
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-archive me-1"></i>{{ $hasContributions ? 'Archive Campaign' : 'Delete Campaign' }}
                    </button>
                </form>
            </details>
        @elseif ($campaign->status === 'archived')
            <div class="alert alert-secondary" role="note">This campaign is archived and is no longer visible to the public.</div>
        @else
            <div class="alert alert-secondary" role="note">This campaign is suspended and cannot be edited or removed.</div>
        @endif
    @endcan

    <x-campaign.report :campaign="$campaign" :has-pending-report="$hasPendingReport ?? false" />

    <div class="d-flex flex-wrap gap-2 mt-4">
        @can('viewBackers', $campaign)
            <a class="btn btn-outline-dp" href="{{ route('campaigns.backers', $campaign->id) }}">
                <i class="bi bi-people me-1" aria-hidden="true"></i>View Backers
            </a>
        @endcan
        @can('update', $campaign)
            @if ($campaign->status !== 'suspended')
                <a class="btn btn-dp-primary" href="{{ route('campaigns.edit', $campaign->id) }}">Edit Campaign</a>
            @endif
        @endcan
        @can('manageCollaborators', $campaign)
            <a class="btn btn-outline-dp" href="{{ route('campaigns.collaborators.index', $campaign->id) }}">
                <i class="bi bi-people-fill me-1" aria-hidden="true"></i>Manage Collaborators
            </a>
        @endcan
        @if ($campaign->isOfficialPlatform())
            <a class="btn btn-dp-primary" href="{{ route('platform.support') }}">
                <i class="bi bi-gem me-1" aria-hidden="true"></i>Direct Platform Donation Page
            </a>
        @endif
        <a class="btn btn-outline-dp" href="{{ route('campaigns.index') }}">All Campaigns</a>
        @auth
            <a class="btn btn-outline-dp" href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a>
            <a class="btn btn-outline-dp" href="{{ route('campaigns.create') }}">Create Another Campaign</a>
        @endauth
    </div>
</article>
@endsection
