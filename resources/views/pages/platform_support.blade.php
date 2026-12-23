@extends('layouts.app')

@section('title', 'Support Dice & Pixel | ' . config('app.name'))

@section('content')
{{-- US49 (Innovation): Official Site Campaign, Infinite Support, Aesthetic Global & Personal Tiers, and Comments --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Support Dice &amp; Pixel</li>
    </ol>
</nav>

<section id="platform-support" class="dp-support-bg-{{ $milestoneState['tierSlug'] }}">
    @if ($paymentCancelled)
        <div class="alert alert-warning" role="status">Checkout was cancelled.</div>
    @endif
    <x-form.summary title="Your donation could not be processed. Check the highlighted fields." />

    <header class="dp-platform-hero dp-tier-{{ $milestoneState['tierSlug'] }} mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="dp-badge dp-badge-official">
                <i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Official Platform Campaign
            </span>
            <span class="dp-badge dp-tier-pill">
                <i class="bi {{ $milestoneState['tierIcon'] }} me-1" aria-hidden="true"></i>Tier {{ $milestoneState['tier'] }} / {{ $milestoneState['totalTiers'] }}: {{ $milestoneState['tierLabel'] }}
            </span>
            <span class="dp-badge dp-badge-active">Ongoing &middot; Unlimited</span>
        </div>

        <h1 class="mb-2 dp-platform-title">{{ $campaign->title }}</h1>
        <p class="dp-lead mb-4">{{ $campaign->description }}</p>

        <div class="dp-funding-progress mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                <span>
                    <strong>{{ number_format($raised, 2) }} EUR</strong> raised in total
                    @if ($milestoneState['nextMilestone'])
                        &middot; Next global theme:
                        <strong>{{ number_format((float) $milestoneState['nextMilestone']['amount'], 2) }} EUR</strong>
                        ({{ $milestoneState['nextMilestone']['title'] }})
                    @else
                        &middot; <strong>All {{ $milestoneState['totalTiers'] }} global checkpoints unlocked</strong>: infinite support active!
                    @endif
                </span>
                <span class="dp-progress-label">
                    @if ($milestoneState['nextMilestone'])
                        {{ number_format($milestoneState['remaining'], 2) }} EUR to unlock ({{ number_format($milestoneState['progressPercent'], 1) }}%)
                    @else
                        100% Unlocked &middot; Unlimited
                    @endif
                </span>
            </div>
            <div
                class="progress dp-progress mt-2"
                role="progressbar"
                aria-label="Global aesthetic checkpoint progress for {{ $campaign->title }}"
                aria-valuenow="{{ $milestoneState['progressPercent'] }}"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="progress-bar" style="width: {{ $milestoneState['progressPercent'] }}%"></div>
            </div>
        </div>

        <div class="dp-stat-grid mb-4">
            <div class="dp-stat">
                <span class="dp-stat-value">{{ number_format($raised, 2) }} EUR</span>
                <span class="dp-stat-label">Total raised (unlimited)</span>
            </div>
            <div class="dp-stat">
                <span class="dp-stat-value">{{ $milestoneState['tierLabel'] }}</span>
                <span class="dp-stat-label">Global aesthetic tier</span>
            </div>
            <div class="dp-stat">
                <span class="dp-stat-value">{{ number_format($backersCount) }}</span>
                <span class="dp-stat-label">{{ $backersCount === 1 ? 'Supporter' : 'Supporters' }}</span>
            </div>
            <div class="dp-stat">
                @auth
                    <span class="dp-stat-value">{{ $personalMilestoneState['tierLabel'] }}</span>
                    <span class="dp-stat-label">Your rank ({{ number_format($userDonated, 2) }} EUR)</span>
                @else
                    <span class="dp-stat-value">Sign in</span>
                    <span class="dp-stat-label">Unlock personal page styles</span>
                @endauth
            </div>
        </div>

        <div>
            <h2 class="h6 text-uppercase fw-bold mb-2">Global Aesthetic Checkpoints ({{ $milestoneState['tier'] }} / {{ $milestoneState['totalTiers'] }})</h2>
            <div class="dp-milestones-grid">
                @foreach ($milestoneState['milestones'] as $milestone)
                    <div class="dp-milestone-item dp-milestone-compact dp-milestone-slug-{{ $milestone['slug'] }} {{ $milestone['unlocked'] ? 'is-unlocked' : ($milestone['isNext'] ? 'is-next' : '') }}">
                        <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                            <span class="d-inline-flex align-items-center gap-1 fw-bold small text-nowrap">
                                <span class="dp-swatch dp-swatch-{{ $milestone['slug'] }}" aria-hidden="true"></span>
                                {{ number_format((float) $milestone['amount'], 0) }} EUR
                            </span>
                            @if ($milestone['unlocked'])
                                <span class="badge text-bg-success" title="Unlocked"><i class="bi bi-check2" aria-hidden="true"></i></span>
                            @elseif ($milestone['isNext'])
                                <span class="badge text-bg-primary">Next</span>
                            @endif
                        </div>
                        <div class="fw-semibold small text-truncate" title="{{ $milestone['title'] }}">
                            <i class="bi {{ $milestone['icon'] }} me-1" aria-hidden="true"></i>{{ $milestone['title'] }}
                        </div>
                        <p class="dp-meta dp-milestone-perk mb-0">{{ $milestone['perk'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </header>

    <div class="row g-4 align-items-stretch mb-4">
        <div class="col-lg-6">
            <article class="dp-platform-panel dp-personal-panel dp-personal-tier-{{ $personalMilestoneState['tierSlug'] }} h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h4 mb-0">
                        <i class="bi bi-gem me-2 dp-support-accent" aria-hidden="true"></i>Direct Platform Donation
                    </h2>
                    @auth
                        <span class="dp-badge dp-personal-crest">
                            <i class="bi {{ $personalMilestoneState['tierIcon'] }} me-1" aria-hidden="true"></i>{{ $personalMilestoneState['tierLabel'] }}
                        </span>
                    @endauth
                </div>

                @if (! $canAcceptDonations)
                    <div class="alert alert-secondary mb-0" role="note">
                        The official platform support campaign is not currently accepting donations.
                    </div>
                @elseif (Auth::guest())
                    <div class="alert alert-info mb-3" role="note">
                        Sign in to donate and unlock personal cosmetic styles on your support dashboard.
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-dp-primary" href="{{ route('login') }}">Sign in to donate</a>
                        <a class="btn btn-outline-dp" href="{{ route('register') }}">Create an account</a>
                    </div>
                @elseif (! $canDonate)
                    <div class="alert alert-warning mb-3" role="note">
                        @if (Auth::id() === $campaign->user_id)
                            You manage this official platform campaign, so you cannot donate to it directly.
                        @else
                            Your account cannot make donations.
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @can('viewBackers', $campaign)
                            <a class="btn btn-outline-dp" href="{{ route('campaigns.backers', $campaign->id) }}">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>View Backers
                            </a>
                        @endcan
                        @can('update', $campaign)
                            <a class="btn btn-dp-primary" href="{{ route('campaigns.edit', $campaign->id) }}">
                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit Campaign
                            </a>
                        @endcan
                    </div>
                @else
                    <form method="POST" action="{{ route('platform.support.donate') }}" data-guided-form novalidate>
                        <x-csrf />

                        <div class="mb-3">
                            <span class="form-label d-block">Quick donation amount</span>
                            <div class="d-flex flex-wrap gap-2" role="group" aria-label="Preset donation amounts">
                                @foreach ($presets as $preset)
                                    <button
                                        type="button"
                                        class="btn btn-outline-dp btn-sm dp-preset-btn"
                                        data-donation-preset="{{ $preset }}"
                                    >{{ $preset }} EUR</button>
                                @endforeach
                            </div>
                        </div>

                        <x-form.field
                            name="amount"
                            id="platform-donation-amount"
                            type="number"
                            label="Donation amount (EUR)"
                            placeholder="e.g. 25.00"
                            help="Minimum {{ number_format(\App\Models\Contribution::MIN_PLATFORM_DONATION_AMOUNT, 2) }} EUR, maximum {{ number_format(\App\Models\Contribution::MAX_MONETARY_AMOUNT, 2) }} EUR per donation. You will be redirected to Stripe to pay."
                            step="0.01"
                            min="{{ \App\Models\Contribution::MIN_PLATFORM_DONATION_AMOUNT }}"
                            max="{{ \App\Models\Contribution::MAX_MONETARY_AMOUNT }}"
                            inputmode="decimal"
                            required
                        />

                        <div class="form-check mb-3">
                            <input
                                id="platform-donation-anonymous"
                                name="is_anonymous"
                                type="checkbox"
                                class="form-check-input"
                                value="1"
                                @checked(old('is_anonymous'))
                            >
                            <label class="form-check-label" for="platform-donation-anonymous">Donate anonymously</label>
                            <div class="form-text">
                                Hide your name from the leaderboard and public profile badges. Anonymous donations still unlock your private milestones and skins (visible only to you unless switched to public in My contributions).
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dp-primary dp-donate-btn">
                            <i class="bi bi-credit-card me-1" aria-hidden="true"></i>Donate to Dice &amp; Pixel
                        </button>
                    </form>
                @endif
            </article>
        </div>

        <div class="col-lg-6">
            <article class="dp-platform-panel dp-personal-panel dp-personal-tier-{{ $personalMilestoneState['tierSlug'] }} h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h4 mb-0">Personal Cosmetic Milestones</h2>
                    @auth
                        <span class="dp-badge dp-personal-crest">
                            Tier {{ $personalMilestoneState['unlockedTier'] }} / {{ $personalMilestoneState['totalTiers'] }}
                        </span>
                    @endauth
                </div>

                @auth
                    <p class="dp-meta mb-2">
                        Your lifetime total: <strong>{{ number_format($userDonated, 2) }} EUR</strong>
                        @if ($personalMilestoneState['nextMilestone'])
                            &middot; {{ number_format($personalMilestoneState['remaining'], 2) }} EUR to unlock
                            <strong>{{ $personalMilestoneState['nextMilestone']['title'] }}</strong>
                        @else
                            &middot; <strong>All {{ $personalMilestoneState['totalTiers'] }} personal styles unlocked!</strong>
                        @endif
                        &middot; Displayed on <a href="{{ route('users.show', Auth::id()) }}">your profile</a>.
                    </p>
                    <div
                        class="progress dp-progress mb-3"
                        role="progressbar"
                        aria-label="Personal aesthetic milestone progress"
                        aria-valuenow="{{ $personalMilestoneState['progressPercent'] }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <div class="progress-bar" style="width: {{ $personalMilestoneState['progressPercent'] }}%"></div>
                    </div>
                @else
                    <p class="dp-meta mb-3">
                        Sign in to track your own donations and unlock exclusive cosmetic styles here and on your profile.
                    </p>
                @endauth

                <div class="dp-personal-milestones-grid">
                    @foreach ($personalMilestoneState['milestones'] as $milestone)
                        <div class="dp-milestone-item dp-milestone-slug-{{ $milestone['slug'] }} {{ $milestone['unlocked'] ? 'is-unlocked' : ($milestone['isNext'] ? 'is-next' : '') }}">
                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                <span class="d-inline-flex align-items-center gap-1 fw-bold small text-nowrap">
                                    <span class="dp-swatch dp-swatch-{{ $milestone['slug'] }}" aria-hidden="true"></span>
                                    {{ number_format((float) $milestone['amount'], 0) }} EUR
                                </span>
                                @if ($milestone['unlocked'])
                                    <span class="badge text-bg-success" title="Unlocked">
                                        <i class="bi bi-check2" aria-hidden="true"></i>
                                    </span>
                                @elseif ($milestone['isNext'])
                                    <span class="badge text-bg-primary">Next</span>
                                @endif
                            </div>
                            <div class="fw-semibold small">
                                <i class="bi {{ $milestone['icon'] }} me-1" aria-hidden="true"></i>{{ $milestone['title'] }}
                            </div>
                            <p class="dp-meta dp-milestone-perk mb-0">{{ $milestone['perk'] }}</p>
                        </div>
                    @endforeach
                </div>
            </article>
        </div>
    </div>

    <article class="dp-platform-panel mb-5" aria-labelledby="top-supporters-title">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 id="top-supporters-title" class="h4 mb-0">
                    <i class="bi bi-trophy-fill me-2 dp-leaderboard-trophy" aria-hidden="true"></i>Top Platform Supporters
                </h2>
                <p class="dp-meta mb-0">Top 10 lifetime contributors to Dice &amp; Pixel.</p>
            </div>
            <span class="dp-badge dp-badge-official">Top {{ min(10, max(1, $topSupporters->count())) }} Leaderboard</span>
        </div>

        @if ($topSupporters->isEmpty())
            <div class="dp-empty py-4">
                <i class="bi bi-trophy fs-4 d-block mb-2" aria-hidden="true"></i>
                <p class="mb-0">No platform donations yet. Be the first to claim #1 on the leaderboard!</p>
            </div>
        @else
            <ol class="dp-leaderboard-grid mb-0">
                @foreach ($topSupporters as $index => $supporter)
                    @php($rank = $index + 1)
                    <li class="dp-leaderboard-row {{ $rank <= 3 ? 'dp-leaderboard-rank-' . $rank : '' }}">
                        <div class="d-flex align-items-center gap-2 dp-leaderboard-supporter">
                            <span class="dp-rank-badge {{ $rank <= 3 ? 'dp-rank-badge-' . $rank : '' }}">#{{ $rank }}</span>
                            <div class="dp-leaderboard-identity">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if ($supporter['isAnonymous'])
                                        <strong class="text-truncate">
                                            <i class="bi bi-incognito me-1 text-secondary" aria-hidden="true"></i>Anonymous backer
                                        </strong>
                                    @else
                                        @auth
                                            <a href="{{ route('users.show', $supporter['userId']) }}" class="fw-bold text-decoration-none dp-leaderboard-name">
                                                {{ $supporter['name'] }}
                                            </a>
                                        @else
                                            <strong class="dp-leaderboard-name">{{ $supporter['name'] }}</strong>
                                        @endauth
                                        @if (($supporter['tier'] ?? 0) > 0)
                                            <span class="dp-badge dp-leaderboard-tier dp-profile-tier-{{ $supporter['tierSlug'] }}">
                                                <i class="bi {{ $supporter['tierIcon'] }} me-1" aria-hidden="true"></i>{{ $supporter['tierLabel'] }}
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="fw-bold text-nowrap dp-leaderboard-amount">{{ number_format($supporter['totalAmount'], 2) }} EUR</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </article>

    <x-campaign.comments :campaign="$campaign" :comments="$comments" />
</section>
@endsection
