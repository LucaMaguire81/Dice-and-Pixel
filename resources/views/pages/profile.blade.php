@extends('layouts.app')

@section('title', $profileUser->name . ' | ' . config('app.name'))

@section('content')
{{-- US29 / R106 / UI20: Individual User Profile --}}
@php($hasPlatformTier = ($platformTier['tier'] ?? 0) > 0)
<section id="user-profile" class="{{ $hasPlatformTier ? 'dp-profile-bg-' . $platformTier['tierSlug'] : '' }}">
    <header class="dp-profile-header {{ $hasPlatformTier ? 'dp-profile-header-tiered dp-profile-header-' . $platformTier['tierSlug'] : '' }}">
        <div class="d-flex align-items-center gap-3 dp-profile-heading">
            @if ($profileUser->photoUrl())
                <img
                    class="profile-avatar {{ $hasPlatformTier ? 'dp-avatar-tier-' . $platformTier['tierSlug'] : '' }}"
                    src="{{ $profileUser->photoUrl() }}"
                    alt="{{ $profileUser->name }} profile photo"
                >
            @else
                <div class="profile-avatar profile-avatar-placeholder {{ $hasPlatformTier ? 'dp-avatar-tier-' . $platformTier['tierSlug'] : '' }}" aria-hidden="true">
                    {{ strtoupper(mb_substr($profileUser->name, 0, 1)) }}
                </div>
            @endif

            <div class="dp-profile-heading-text">
                <h1 class="mb-1 dp-profile-username {{ $hasPlatformTier ? 'dp-username-tier-' . $platformTier['tierSlug'] : '' }}">{{ $profileUser->name }}</h1>
                @if ($hasPlatformTier)
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <a
                            href="{{ route('platform.support') }}"
                            class="dp-badge dp-profile-tier-{{ $platformTier['tierSlug'] }} text-decoration-none"
                        >
                            <i class="bi {{ $platformTier['tierIcon'] }} me-1" aria-hidden="true"></i>{{ $platformTier['tierLabel'] }} &middot; Platform Supporter
                        </a>
                    </div>
                @else
                    <p class="dp-meta mb-0">User Profile</p>
                @endif
            </div>
        </div>

        @if (Auth::user()?->can('update', $profileUser) || Auth::user()?->can('delete', $profileUser))
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($isOwner && count($platformTier['unlockedMilestones'] ?? []) >= 2)
                    <div class="dropdown">
                        <button
                            type="button"
                            class="btn btn-outline-dp dp-skin-switcher-btn dropdown-toggle"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="bi bi-palette2 me-1" aria-hidden="true"></i>Skin
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end dp-skin-menu">
                            <li class="dropdown-header">Supporter Skins</li>
                            <li>
                                <form method="POST" action="{{ route('users.supporterTheme', $profileUser->id) }}">
                                    <x-csrf />
                                    @method('PATCH')
                                    <input type="hidden" name="equipped_platform_tier" value="">
                                    <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between gap-2 {{ $platformTier['equippedSlug'] === null ? 'active' : '' }}">
                                        <span class="d-inline-flex align-items-center gap-2">
                                            <i class="bi bi-stars" aria-hidden="true"></i>
                                            <span>Auto (Highest Unlocked)</span>
                                        </span>
                                        @if ($platformTier['equippedSlug'] === null)
                                            <i class="bi bi-check2" aria-hidden="true"></i>
                                        @endif
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            @foreach ($platformTier['unlockedMilestones'] as $milestone)
                                @php($isSelected = $platformTier['equippedSlug'] === $milestone['slug'])
                                <li>
                                    <form method="POST" action="{{ route('users.supporterTheme', $profileUser->id) }}">
                                        <x-csrf />
                                        @method('PATCH')
                                        <input type="hidden" name="equipped_platform_tier" value="{{ $milestone['slug'] }}">
                                        <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between gap-2 {{ $isSelected ? 'active' : '' }}">
                                            <span class="d-inline-flex align-items-center gap-2">
                                                <span class="dp-swatch dp-swatch-{{ $milestone['slug'] }}" aria-hidden="true"></span>
                                                <span>{{ $milestone['title'] }}</span>
                                            </span>
                                            @if ($isSelected)
                                                <i class="bi bi-check2" aria-hidden="true"></i>
                                            @endif
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('users.supporterTheme', $profileUser->id) }}">
                                    <x-csrf />
                                    @method('PATCH')
                                    <input type="hidden" name="equipped_platform_tier" value="none">
                                    <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between gap-2 {{ $platformTier['equippedSlug'] === 'none' ? 'active' : '' }}">
                                        <span>Default (No Skin)</span>
                                        @if ($platformTier['equippedSlug'] === 'none')
                                            <i class="bi bi-check2" aria-hidden="true"></i>
                                        @endif
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endif
                @can('update', $profileUser)
                    <a class="btn btn-dp-primary dp-profile-edit-btn" href="{{ route('users.edit', $profileUser->id) }}">
                        <i class="bi bi-pencil-square me-1"></i>Edit Profile
                    </a>
                @endcan
                @can('delete', $profileUser)
                    <a class="btn btn-outline-danger" href="{{ route('users.edit', $profileUser->id) }}#delete-account">
                        <i class="bi bi-trash me-1"></i>Delete Account
                    </a>
                @endcan
            </div>
        @endif
    </header>

    <div class="dp-profile-grid">
        <article class="dp-profile-card">
            <h2 class="h5 mb-3">Profile Details</h2>

            <div class="dp-profile-identity">
                <dl class="dp-profile-details">
                    <dt>Name</dt>
                    <dd>{{ $profileUser->name }}</dd>

                    <dt>Email</dt>
                    <dd>{{ $profileUser->email }}</dd>

                    <dt>Contact details</dt>
                    <dd class="dp-pre-wrap">{{ $profileUser->contact_details ?: 'Not provided' }}</dd>

                    <dt>Member since</dt>
                    <dd>{{ $profileUser->created_at?->format('Y-m-d') ?? 'N/A' }}</dd>

                    <dt>Status</dt>
                    <dd>{{ ucfirst($profileUser->status ?? 'active') }}</dd>
                </dl>
            </div>
        </article>

        <article class="dp-profile-card">
            <h2 class="h5 mb-3">Created campaigns ({{ $campaigns->count() }})</h2>

            @if ($campaigns->isEmpty())
                <p class="dp-meta mb-0">No campaigns created yet.</p>
            @else
                <ul class="dp-profile-list">
                    @foreach ($campaigns as $campaign)
                        <li>
                            <div>
                                <a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a>
                                <p class="dp-meta mb-0">
                                    <strong>Status:</strong> {{ ucfirst($campaign->status) }}
                                    @if ($campaign->category)
                                        | <strong>Category:</strong> {{ $campaign->category->name }}
                                    @endif
                                    | <strong>Raised:</strong> {{ number_format((float) ($campaign->raised ?? 0), 2) }}
                                    of {{ number_format((float) $campaign->goal, 2) }} EUR
                                </p>
                            </div>

                            @if ($isOwner)
                                <a class="btn btn-outline-dp btn-sm" href="{{ route('campaigns.edit', $campaign->id) }}">Manage</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($isOwner)
                <p class="dp-panel-footer mb-0">
                    <a href="{{ route('users.campaigns', $profileUser->id) }}">View all my campaigns</a>
                    ·
                    <a href="{{ route('users.comments', $profileUser->id) }}">Comments on my campaigns</a>
                    ·
                    <a href="{{ route('users.campaigns.contributions', $profileUser->id) }}">Contributions to my campaigns</a>
                </p>
            @endif
        </article>

        @if ($isOwner)
            <article class="dp-profile-card">
                <h2 class="h5 mb-3">My contributions ({{ $contributionsCount }})</h2>

                @if ($recentContributions->isEmpty())
                    <p class="dp-meta mb-0">You have not contributed to any campaign yet.</p>
                @else
                    <ul class="dp-profile-list">
                        @foreach ($recentContributions as $contribution)
                            <li>
                                <div>
                                    @if ($contribution->campaign)
                                        <a href="{{ route('campaigns.show', $contribution->campaign_id) }}">
                                            {{ $contribution->campaign->title }}
                                        </a>
                                    @else
                                        <span>Deleted campaign</span>
                                    @endif
                                    <p class="dp-meta mb-0">
                                        {{ $contribution->typeLabel() }}
                                        @if ($contribution->amountLabel())
                                            · {{ $contribution->amountLabel() }}
                                        @endif
                                    </p>
                                </div>

                                <span class="status {{ $contribution->is_valid ? 'status-valid' : 'status-invalid' }}">
                                    {{ $contribution->is_valid ? 'Valid' : 'Invalidated' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="dp-panel-footer mb-0">
                    <a href="{{ route('users.contributions', $profileUser->id) }}">View all contributions</a>
                    ·
                    <a href="{{ route('users.updates', $profileUser->id) }}">Updates from campaigns I support</a>
                </p>
            </article>

            <article class="dp-profile-card">
                <h2 class="h5 mb-3">Followed campaigns ({{ $followsCount }})</h2>

                @if ($followedCampaigns->isEmpty())
                    <p class="dp-meta mb-0">You are not following any campaigns yet.</p>
                @else
                    <ul class="dp-profile-list">
                        @foreach ($followedCampaigns as $follow)
                            @if ($follow->campaign)
                                <li>
                                    <div>
                                        <a href="{{ route('campaigns.show', $follow->campaign->id) }}">
                                            {{ $follow->campaign->title }}
                                        </a>
                                        <p class="dp-meta mb-0">
                                            <strong>Status:</strong> {{ ucfirst($follow->campaign->status) }}
                                            @if ($follow->campaign->category)
                                                | <strong>Category:</strong> {{ $follow->campaign->category->name }}
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif

                <p class="dp-panel-footer mb-0">
                    <a href="{{ route('users.following', $profileUser->id) }}">View all followed campaigns</a>
                </p>
            </article>
        @endif
    </div>
</section>
@endsection
