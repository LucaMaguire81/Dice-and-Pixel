@extends('layouts.app')

@section('title', 'Campaigns | ' . config('app.name'))

@section('content')
{{-- US18 / US19 / R202 / R204 / UI10: unified campaign discovery page --}}
<section id="campaigns-catalogue">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-2">
        <div>
            <h1 class="mb-1">Campaigns</h1>
            <p class="dp-lead mb-0">
                Search and discover independent games by keyword, category, status or deadline.
                Results update as you type or change a filter.
            </p>
        </div>
        @auth
            <a class="btn btn-dp-primary" href="{{ route('users.campaigns', Auth::id()) }}">
                <i class="bi bi-collection me-1"></i>My Campaigns
            </a>
        @endauth
    </header>

    @error('contribution')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form
        id="campaigns-filter-form"
        class="dp-discovery-form mb-4"
        method="GET"
        action="{{ route('campaigns.index') }}"
        data-api-url="{{ route('api.campaigns.index') }}"
    >
        <div class="dp-discovery-primary">
            <div class="dp-discovery-field dp-discovery-keywords">
                <label for="search-q" class="form-label">Keywords</label>
                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                    <input
                        id="search-q"
                        name="q"
                        type="search"
                        class="form-control"
                        value="{{ $q }}"
                        maxlength="{{ \App\Http\Controllers\CampaignSearchController::MAX_QUERY_LENGTH }}"
                        placeholder="Search by title, description, or game genre..."
                    >
                </div>
            </div>

            <div class="dp-discovery-field">
                <label for="search-mode" class="form-label">Search mode</label>
                <select id="search-mode" name="mode" class="form-select">
                    <option value="fulltext" @selected($mode === 'fulltext')>Full-text keyword search</option>
                    <option value="exact" @selected($mode === 'exact')>Exact match</option>
                    <option value="advanced" @selected($mode === 'advanced')>Full-context (advanced)</option>
                </select>
            </div>

            <div class="dp-discovery-field">
                <label for="filter-sort" class="form-label">Sort by</label>
                <select id="filter-sort" name="sort" class="form-select">
                    <option value="active" @selected($selectedSort === 'active')>Most active</option>
                    <option value="recent" @selected($selectedSort === 'recent')>Most recent</option>
                    <option value="popular" @selected($selectedSort === 'popular')>Most popular</option>
                    <option value="deadline" @selected($selectedSort === 'deadline')>Soonest deadline</option>
                </select>
            </div>
        </div>

        <div class="dp-discovery-filters">
            <div class="dp-discovery-field">
                <label for="filter-category" class="form-label">Category</label>
                <select id="filter-category" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="dp-discovery-field">
                <label for="filter-status" class="form-label">Status</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="active" @selected($selectedStatus === 'active')>Active</option>
                    <option value="successful" @selected($selectedStatus === 'successful')>Successful</option>
                    <option value="unsuccessful" @selected($selectedStatus === 'unsuccessful')>Unsuccessful</option>
                </select>
            </div>

            <div class="dp-discovery-field">
                <label for="filter-deadline" class="form-label">Deadline</label>
                <select id="filter-deadline" name="deadline" class="form-select">
                    <option value="">Any deadline</option>
                    <option value="open" @selected($selectedDeadline === 'open')>Open (not ended)</option>
                    <option value="7days" @selected($selectedDeadline === '7days')>Ending within 7 days</option>
                    <option value="30days" @selected($selectedDeadline === '30days')>Ending within 30 days</option>
                    <option value="ended" @selected($selectedDeadline === 'ended')>Ended</option>
                </select>
            </div>

            <div class="dp-discovery-actions">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('campaigns.index') }}" data-catalogue-reset>
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </a>
            </div>
        </div>

        <details
            class="dp-advanced"
            @if ($mode === 'advanced' || $creator !== '' || $minGoal !== '' || $maxGoal !== '') open @endif
        >
            <summary>
                <span><i class="bi bi-sliders me-2"></i>Advanced (full-context) options</span>
                <i class="bi bi-chevron-down dp-advanced-chevron" aria-hidden="true"></i>
            </summary>
            <div class="dp-advanced-fields">
                <div class="dp-discovery-field">
                    <label for="search-creator" class="form-label">Creator</label>
                    <input
                        id="search-creator"
                        name="creator"
                        type="text"
                        class="form-control"
                        value="{{ $creator }}"
                        maxlength="{{ \App\Http\Controllers\CampaignSearchController::MAX_CREATOR_LENGTH }}"
                        placeholder="Creator name"
                    >
                </div>

                <div class="dp-discovery-field">
                    <label for="search-min-goal" class="form-label">Min goal (EUR)</label>
                    <input
                        id="search-min-goal"
                        name="min_goal"
                        type="number"
                        min="0"
                        max="{{ \App\Models\Campaign::MAX_GOAL }}"
                        step="0.01"
                        class="form-control"
                        value="{{ $minGoal }}"
                        placeholder="Min goal (EUR)"
                        aria-describedby="search-goal-help"
                    >
                    <div id="search-goal-help" class="form-text">Leave the goal fields empty to ignore the funding goal.</div>
                </div>

                <div class="dp-discovery-field">
                    <label for="search-max-goal" class="form-label">Max goal (EUR)</label>
                    <input
                        id="search-max-goal"
                        name="max_goal"
                        type="number"
                        min="0"
                        max="{{ \App\Models\Campaign::MAX_GOAL }}"
                        step="0.01"
                        class="form-control"
                        value="{{ $maxGoal }}"
                        placeholder="Max goal (EUR)"
                    >
                </div>
            </div>
        </details>
    </form>

    <p id="catalogue-status" class="dp-meta fw-semibold" role="status" aria-live="polite">
        Showing {{ $campaigns->total() }} {{ $campaigns->total() === 1 ? 'campaign' : 'campaigns' }}
        @if ($q !== '')
            for &ldquo;{{ $q }}&rdquo;
        @endif
    </p>

    <div id="catalogue-results">
        @if ($campaigns->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                @if ($hasFilters)
                    <p class="mb-0">No campaigns match your search or filters.</p>
                @else
                    <p class="mb-0">No active campaigns are currently available.</p>
                @endif
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                @foreach ($campaigns as $campaign)
                    <x-campaign-card :campaign="$campaign" variant="catalogue" />
                @endforeach
            </div>
        @endif
    </div>

    <div id="catalogue-pagination" class="mt-4">
        {{ $campaigns->links() }}
    </div>
</section>
@endsection
