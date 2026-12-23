@extends('layouts.app')

@section('title', 'Backers: ' . $campaign->title . ' | ' . config('app.name'))

@section('content')
{{-- US31: Campaign backers and support history visible only to the campaign creator --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Backers</li>
    </ol>
</nav>

<section id="campaign-backers">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="mb-0">Campaign Backers</h1>
                <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
            </div>
            <p class="dp-lead mb-0">
                Supporters of <strong>{{ $campaign->title }}</strong>
                @if ($campaign->category)
                    ({{ $campaign->category->name }})
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('campaigns.show', $campaign->id) }}">
                <i class="bi bi-eye me-1" aria-hidden="true"></i>View Campaign
            </a>
            <a class="btn btn-outline-dp" href="{{ route('users.campaigns', Auth::id()) }}">
                <i class="bi bi-collection me-1" aria-hidden="true"></i>My Campaigns
            </a>
        </div>
    </header>

    <div class="dp-stat-grid mb-4">
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($raised, 2) }} EUR</span>
            <span class="dp-stat-label">Valid raised (of {{ number_format((float) $campaign->goal, 2) }} EUR)</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($monetaryBackersCount) }}</span>
            <span class="dp-stat-label">Monetary {{ $monetaryBackersCount === 1 ? 'backing' : 'backings' }}</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($likesCount) }}</span>
            <span class="dp-stat-label">{{ $likesCount === 1 ? 'Like' : 'Likes' }}</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($socialSupportCount) }}</span>
            <span class="dp-stat-label">{{ $socialSupportCount === 1 ? 'Social support' : 'Social supports' }}</span>
        </div>
    </div>

    <form method="GET" action="{{ route('campaigns.backers', $campaign->id) }}" class="dp-search-form mb-4" role="search" data-ajax-filter-form data-ajax-filter-target="campaign-backers-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <label for="backers-type" class="form-label">Support type</label>
                <select id="backers-type" name="type" class="form-select">
                    <option value="">All types</option>
                    <option value="monetary" @selected($selectedType === 'monetary')>Monetary</option>
                    <option value="non_monetary" @selected($selectedType === 'non_monetary')>Non-monetary</option>
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label for="backers-validity" class="form-label">Status</label>
                <select id="backers-validity" name="validity" class="form-select">
                    <option value="">All statuses</option>
                    <option value="valid" @selected($selectedValidity === 'valid')>Valid</option>
                    <option value="invalid" @selected($selectedValidity === 'invalid')>Invalidated</option>
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filter</button>
                <a class="btn btn-outline-secondary {{ $selectedType !== null || $selectedValidity !== null ? '' : 'd-none' }}" href="{{ route('campaigns.backers', $campaign->id) }}" data-ajax-filter-reset>
                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                </a>
            </div>
        </div>
    </form>

    <div id="campaign-backers-results" aria-live="polite">
        <p class="dp-meta">
            Showing {{ $contributions->firstItem() ?? 0 }}–{{ $contributions->lastItem() ?? 0 }}
            of {{ number_format($contributions->total()) }}
            {{ $contributions->total() === 1 ? 'contribution' : 'contributions' }}
        </p>

        @if ($contributions->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-people fs-3 d-block mb-2" aria-hidden="true"></i>
                @if ($selectedType !== null || $selectedValidity !== null)
                    <p class="mb-2">No backers match the selected filters.</p>
                    <a class="btn btn-outline-dp btn-sm" href="{{ route('campaigns.backers', $campaign->id) }}" data-ajax-filter-reset>Show all backers</a>
                @else
                    <p class="mb-0">This campaign has not received any backers yet.</p>
                @endif
            </div>
        @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table role="table" class="table dp-mobile-table table-hover align-middle mb-0">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col">Backer</th>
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
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Backer</span>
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
