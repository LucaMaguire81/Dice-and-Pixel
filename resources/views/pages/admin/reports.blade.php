@extends('layouts.app')

@section('title', 'Reports | ' . config('app.name'))

@section('content')
{{-- US42 / R505-R506 / UI15: review inappropriate content reported by users --}}
<section id="admin-reports">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Reports</h1>
            <p class="dp-lead mb-0">
                Review content reported by users. Marking a report as reviewed or dismissed closes it;
                removing the reported campaign suspends it and invalidates its contributions, which are kept.
            </p>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <form id="admin-reports-filter" class="dp-search-form mb-4" method="GET" action="{{ route('admin.reports.index') }}" data-ajax-filter-form data-ajax-filter-target="admin-reports-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-6 col-lg-4">
                <label for="admin-report-status" class="form-label">Status</label>
                <select id="admin-report-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}" data-ajax-filter-reset data-ajax-filter-reset-static>Reset</a>
            </div>
        </div>
    </form>

    <div id="admin-reports-results" aria-live="polite">

    <p class="dp-meta">
        Showing {{ $reports->firstItem() ?? 0 }}-{{ $reports->lastItem() ?? 0 }}
        of {{ number_format($reports->total()) }} reports
    </p>

    @if ($reports->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            @if ($selectedStatus !== null)
                <p class="mb-0">No reports match the selected status.</p>
            @else
                <p class="mb-0">There are no reports to review.</p>
            @endif
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Reason</th>
                            <th scope="col">Date</th>
                            <th scope="col">Status</th>
                            <th scope="col">Campaign</th>
                            <th scope="col">Reporter</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td class="text-break" style="max-width: 24rem;">
                                    {{ $report->reason }}
                                </td>
                                <td>
                                    <time datetime="{{ $report->date?->toIso8601String() }}">
                                        {{ $report->date?->format('Y-m-d H:i') ?? 'N/A' }}
                                    </time>
                                </td>
                                <td>
                                    @if ($report->status === 'pending')
                                        <span class="dp-badge dp-badge-pending">Pending</span>
                                    @elseif ($report->status === 'reviewed')
                                        <span class="dp-badge bg-success-subtle text-success-emphasis">Reviewed</span>
                                    @else
                                        <span class="dp-badge bg-secondary-subtle text-secondary-emphasis">Dismissed</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($report->campaign)
                                        @if (in_array($report->campaign->status, ['active', 'successful', 'unsuccessful'], true))
                                            <a href="{{ route('campaigns.show', $report->campaign_id) }}">
                                                {{ $report->campaign->title }}
                                            </a>
                                        @else
                                            <span>{{ $report->campaign->title }}</span>
                                            <span class="dp-badge dp-badge-{{ $report->campaign->status }} ms-1">
                                                {{ ucfirst($report->campaign->status) }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-secondary">Deleted campaign</span>
                                    @endif
                                </td>
                                <td>{{ $report->reporter?->name ?? 'N/A' }}</td>
                                <td>
                                    @if ($report->status === 'pending')
                                        <form
                                            method="POST"
                                            action="{{ route('admin.reports.review', $report->id) }}"
                                            class="d-flex flex-column gap-2"
                                        >
                                            <x-csrf />
                                            <div class="form-check mb-0">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="remove_content"
                                                    value="1"
                                                    id="remove-content-{{ $report->id }}"
                                                >
                                                <label class="form-check-label small" for="remove-content-{{ $report->id }}">
                                                    Remove reported campaign content
                                                </label>
                                                <div class="form-text">
                                                    This suspends the campaign. Its contributions are invalidated but kept.
                                                </div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1">
                                                <button type="submit" name="status" value="reviewed" class="btn btn-sm btn-dp-primary">
                                                    Mark reviewed
                                                </button>
                                                <button type="submit" name="status" value="dismissed" class="btn btn-sm btn-outline-secondary">
                                                    Dismiss
                                                </button>
                                            </div>
                                        </form>
                                    @else
                                        <span class="dp-meta">No pending action</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $reports->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
