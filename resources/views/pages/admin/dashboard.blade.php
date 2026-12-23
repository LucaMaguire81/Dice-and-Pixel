@extends('layouts.app')

@section('title', 'Administration | ' . config('app.name'))

@section('content')
{{-- US41 / R501 / UI15: Administration dashboard --}}
<section id="admin-dashboard">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Administration</h1>
            <p class="dp-lead mb-0">Monitor platform activity and moderate campaigns.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('admin.campaigns.index') }}">
                <i class="bi bi-collection me-1"></i>Manage campaigns
            </a>
            <a class="btn btn-outline-dp" href="{{ route('admin.categories.index') }}">
                <i class="bi bi-tags me-1"></i>Manage categories
            </a>
            @if (Route::has('admin.appeals.index'))
                <a class="btn btn-outline-dp" href="{{ route('admin.appeals.index') }}">
                    <i class="bi bi-shield-exclamation me-1"></i>Suspension appeals
                </a>
            @endif
            <a class="btn btn-outline-dp" href="{{ route('admin.users.index') }}">
                <i class="bi bi-people me-1"></i>Manage users
            </a>
            {{-- US42 owns the reports page; only link when that route exists. --}}
            @if ($hasReportsRoute)
                <a class="btn btn-outline-dp" href="{{ route('admin.reports.index') }}">
                    <i class="bi bi-flag me-1"></i>Reports ({{ $pendingReports }})
                </a>
            @endif
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    {{-- Platform totals --}}
    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
        <div class="col">
            <div class="card dp-card h-100">
                <div class="card-body">
                    <p class="dp-meta mb-1">Total campaigns</p>
                    <p class="display-6 mb-0">{{ number_format($totalCampaigns) }}</p>
                </div>
            </div>
        </div>
        <div class="col">
            <a class="card dp-card h-100 text-decoration-none" href="{{ route('admin.users.index') }}">
                <div class="card-body">
                    <p class="dp-meta mb-1">Registered users</p>
                    <p class="display-6 mb-0">{{ number_format($totalUsers) }}</p>
                </div>
            </a>
        </div>
        <div class="col">
            <div class="card dp-card h-100">
                <div class="card-body">
                    <p class="dp-meta mb-1">Pending reports</p>
                    <p class="display-6 mb-0">{{ number_format($pendingReports) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Campaigns by status --}}
    <h2 class="h4 mb-3">Campaigns by status</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        @foreach ($campaignCounts as $status => $count)
            <div class="col">
                <a class="card dp-card h-100 text-decoration-none" href="{{ route('admin.campaigns.index', ['status' => $status]) }}">
                    <div class="card-body">
                        <span class="dp-badge dp-badge-{{ $status }}">{{ ucfirst($status) }}</span>
                        <p class="h3 mb-0 mt-2">{{ number_format($count) }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- US51: platform analytics charts --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h4 mb-0">Platform analytics</h2>
        <p class="dp-meta mb-0">Monthly charts cover the last {{ \App\Support\PlatformAnalytics::MONTHS }} months</p>
    </div>
    <div class="row row-cols-1 row-cols-xl-2 g-3 mb-4">
        <x-analytics-chart
            chart-id="chart-campaign-status"
            title="Campaigns by status"
            description="Distribution of every campaign in the catalogue."
            :labels="$analytics['campaignStatus']['labels']"
            :values="$analytics['campaignStatus']['values']"
            value-label="Campaigns"
            format="count"
        />
        <x-analytics-chart
            chart-id="chart-top-categories"
            title="Top categories by amount raised"
            description="Five categories with the largest sum of valid monetary contributions."
            :labels="$analytics['topCategories']['labels']"
            :values="$analytics['topCategories']['values']"
            value-label="Raised"
            format="currency"
        />
        <x-analytics-chart
            chart-id="chart-monthly-contributions"
            :counts="$analytics['monthlyContributions']['counts']"
            title="Monetary contributions per month"
            description="Amount raised through valid monetary contributions in each month."
            :labels="$analytics['monthlyContributions']['labels']"
            :values="$analytics['monthlyContributions']['values']"
            value-label="Raised"
            format="currency"
        />
        <x-analytics-chart
            chart-id="chart-monthly-campaigns"
            title="New campaigns per month"
            description="Campaigns created in each month, including drafts."
            :labels="$analytics['monthlyCampaigns']['labels']"
            :values="$analytics['monthlyCampaigns']['values']"
            value-label="New campaigns"
        />
        <x-analytics-chart
            chart-id="chart-monthly-users"
            title="New registered users per month"
            description="Accounts created in each month."
            :labels="$analytics['monthlyUsers']['labels']"
            :values="$analytics['monthlyUsers']['values']"
            value-label="New users"
            format="count"
        />
    </div>

    {{-- Recent campaigns --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h4 mb-0">Recent campaigns</h2>
        <a class="btn btn-outline-dp btn-sm" href="{{ route('admin.campaigns.index') }}">View all campaigns</a>
    </div>

    @if ($recentCampaigns->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            <p class="mb-0">No campaigns have been created yet.</p>
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Campaign</th>
                            <th scope="col">Creator</th>
                            <th scope="col">Category</th>
                            <th scope="col">Raised</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentCampaigns as $campaign)
                            <tr>
                                <td class="fw-semibold">{{ $campaign->title }}</td>
                                <td>{{ $campaign->creator?->name ?? 'N/A' }}</td>
                                <td>{{ $campaign->category?->name ?? 'N/A' }}</td>
                                <td>{{ number_format((float) ($campaign->raised ?? 0), 2) }} EUR</td>
                                <td>
                                    <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                                </td>
                                <td>{{ $campaign->created_at?->format('Y-m-d') ?? 'N/A' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
@endsection

@push('scripts')
    {{-- US51: local chart library (no CDN) and the analytics initialiser. --}}
    <script type="application/json" id="dp-analytics-data">@json($analytics)</script>
    <script src="{{ asset('js/chart.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/admin-analytics.js') }}" defer></script>
@endpush
