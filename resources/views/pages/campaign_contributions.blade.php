@extends('layouts.app')

@section('title', 'Contributions to my campaigns | ' . config('app.name'))

@section('content')
{{-- US36: View contributions made to all campaigns owned by the authenticated creator --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.campaigns', $owner->id) }}">My Campaigns</a></li>
        <li class="breadcrumb-item active" aria-current="page">Contributions to my campaigns</li>
    </ol>
</nav>

<section id="creator-contributions">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Contributions to my campaigns</h1>
            <p class="dp-lead mb-0">
                Track funding, monetary pledges, and community support across all campaigns you created.
            </p>
        </div>

    </header>
    <x-creator-navigation />

    <div id="creator-contributions-stats" class="dp-stat-grid mb-4" aria-live="polite">
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($validRaised, 2) }} EUR</span>
            <span class="dp-stat-label">Valid raised</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($validMonetaryCount) }}</span>
            <span class="dp-stat-label">Monetary {{ $validMonetaryCount === 1 ? 'contribution' : 'contributions' }}</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($validNonMonetaryCount) }}</span>
            <span class="dp-stat-label">Non-monetary {{ $validNonMonetaryCount === 1 ? 'support' : 'supports' }}</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($invalidCount) }}</span>
            <span class="dp-stat-label">Invalidated</span>
        </div>
    </div>

    @if ($campaigns->isNotEmpty())
        <form
            method="GET"
            action="{{ route('users.campaigns.contributions', $owner->id) }}"
            class="dp-search-form mb-4"
            role="search"
            data-ajax-filter-form
            data-ajax-filter-target="creator-contributions-results"
            data-ajax-filter-sync="creator-contributions-stats"
        >
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-lg-4">
                    <label for="contributions-campaign" class="form-label">Campaign</label>
                    <select id="contributions-campaign" name="campaign" class="form-select">
                        <option value="">All my campaigns</option>
                        @foreach ($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" @selected($selectedCampaignId === $campaign->id)>
                                {{ $campaign->title }} ({{ $campaign->contributions_count }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 col-lg-3">
                    <label for="contributions-type" class="form-label">Support type</label>
                    <select id="contributions-type" name="type" class="form-select">
                        <option value="">All types</option>
                        <option value="monetary" @selected($selectedType === 'monetary')>Monetary</option>
                        <option value="non_monetary" @selected($selectedType === 'non_monetary')>Non-monetary</option>
                    </select>
                </div>
                <div class="col-12 col-md-3 col-lg-2">
                    <label for="contributions-validity" class="form-label">Status</label>
                    <select id="contributions-validity" name="validity" class="form-select">
                        <option value="">All statuses</option>
                        <option value="valid" @selected($selectedValidity === 'valid')>Valid</option>
                        <option value="invalid" @selected($selectedValidity === 'invalid')>Invalidated</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-dp-primary">Apply filters</button>
                    <a
                        class="btn btn-outline-secondary {{ $selectedCampaignId !== null || $selectedType !== null || $selectedValidity !== null ? '' : 'd-none' }}"
                        href="{{ route('users.campaigns.contributions', $owner->id) }}"
                        data-ajax-filter-reset
                    >
                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    @endif

    <div id="creator-contributions-results" aria-live="polite">
        <p class="dp-meta">
            Showing {{ $contributions->firstItem() ?? 0 }}–{{ $contributions->lastItem() ?? 0 }}
            of {{ number_format($contributions->total()) }}
            {{ $contributions->total() === 1 ? 'contribution' : 'contributions' }}
        </p>

        @if ($contributions->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-cash-coin fs-3 d-block mb-2" aria-hidden="true"></i>
                @if ($contributions->total() === 0)
                    @if ($selectedCampaignId !== null || $selectedType !== null || $selectedValidity !== null)
                        <p class="mb-2">No contributions match the selected filters.</p>
                        <a class="btn btn-outline-dp btn-sm" href="{{ route('users.campaigns.contributions', $owner->id) }}" data-ajax-filter-reset>Show all contributions</a>
                    @else
                        <p class="mb-2">Your campaigns have not received any contributions yet.</p>
                        <a class="btn btn-outline-dp btn-sm" href="{{ route('users.campaigns', $owner->id) }}">Go to My Campaigns</a>
                    @endif
                @else
                    <p class="mb-2">This page has no contributions.</p>
                    <a class="btn btn-outline-dp btn-sm" href="{{ $contributions->url(1) }}">Back to the first page</a>
                @endif
            </div>
        @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table role="table" class="table dp-mobile-table table-hover align-middle mb-0">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col">Campaign</th>
                            <th role="columnheader" scope="col">Contributor</th>
                            <th role="columnheader" scope="col">Type</th>
                            <th role="columnheader" scope="col">Amount</th>
                            <th role="columnheader" scope="col">Date</th>
                            <th role="columnheader" scope="col">Status</th>
                            <th role="columnheader" scope="col">Visibility</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($contributions as $contribution)
                            <tr role="row">
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Campaign</span>
                                    <div class="dp-mobile-cell-value">
                                        @if ($contribution->campaign)
                                            <a class="fw-semibold" href="{{ route('campaigns.show', $contribution->campaign_id) }}">
                                                {{ $contribution->campaign->title }}
                                            </a>
                                            <div class="dp-meta">
                                                {{ $contribution->campaign->category?->name ?? 'No category' }}
                                                · {{ ucfirst($contribution->campaign->status) }}
                                                · <a href="{{ route('campaigns.backers', $contribution->campaign_id) }}">Backers</a>
                                            </div>
                                        @else
                                            <span class="text-secondary">Deleted campaign</span>
                                        @endif
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Contributor</span>
                                    <div class="dp-mobile-cell-value">
                                        @if ($contribution->is_anonymous)
                                            <span class="text-secondary"><i class="bi bi-incognito me-1" aria-hidden="true"></i>Anonymous backer</span>
                                        @elseif ($contribution->user)
                                            <a class="fw-semibold" href="{{ route('users.show', $contribution->user->id) }}">
                                                {{ $contribution->user->name }}
                                            </a>
                                        @else
                                            <span class="text-secondary">Deleted user</span>
                                        @endif
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Type</span>
                                    <div class="dp-mobile-cell-value">{{ $contribution->typeLabel() }}</div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Amount</span>
                                    <div class="dp-mobile-cell-value">{{ $contribution->amountLabel() ?? 'N/A' }}</div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Date</span>
                                    <div class="dp-mobile-cell-value">
                                        <time datetime="{{ $contribution->date?->toIso8601String() }}">
                                            {{ $contribution->date?->format('Y-m-d H:i') ?? 'N/A' }}
                                        </time>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Status</span>
                                    <div class="dp-mobile-cell-value">
                                        @if ($contribution->is_valid)
                                            <span class="status status-valid">Valid</span>
                                        @else
                                            <span class="status status-invalid">Invalidated</span>
                                        @endif
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Visibility</span>
                                    <div class="dp-mobile-cell-value">{{ $contribution->is_anonymous ? 'Anonymous' : 'Public' }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $contributions->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
