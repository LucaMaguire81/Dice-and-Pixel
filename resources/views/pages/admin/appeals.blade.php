@extends('layouts.app')

@section('title', 'Appeals | ' . config('app.name'))

@section('content')
{{-- US07 (ADM): review suspension and ban appeals --}}
<section id="admin-appeals">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Suspension appeals</h1>
            <p class="dp-lead mb-0">
                Accepting an appeal restores the account to active. Rejecting it leaves the
                suspended or banned status unchanged.
            </p>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <form id="admin-appeals-filter" class="dp-search-form mb-4" method="GET" action="{{ route('admin.appeals.index') }}" data-ajax-filter-form data-ajax-filter-target="admin-appeals-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-6 col-lg-4">
                <label for="admin-appeal-status" class="form-label">Status</label>
                <select id="admin-appeal-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.appeals.index') }}" data-ajax-filter-reset data-ajax-filter-reset-static>Reset</a>
            </div>
        </div>
    </form>

    <div id="admin-appeals-results" aria-live="polite">

    <p class="dp-meta">
        Showing {{ $appeals->firstItem() ?? 0 }}-{{ $appeals->lastItem() ?? 0 }}
        of {{ number_format($appeals->total()) }} appeals
    </p>

    @if ($appeals->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            @if ($selectedStatus !== null)
                <p class="mb-0">No appeals match the selected status.</p>
            @else
                <p class="mb-0">There are no appeals to review.</p>
            @endif
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Account</th>
                            <th scope="col">Message</th>
                            <th scope="col">Submitted</th>
                            <th scope="col">Appeal status</th>
                            <th scope="col">Decision</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appeals as $appeal)
                            <tr>
                                <td>
                                    <span class="fw-semibold d-block">{{ $appeal->user?->name ?? 'Deleted account' }}</span>
                                    <span class="dp-meta d-block">{{ $appeal->user?->email ?? 'N/A' }}</span>
                                    @if ($appeal->user)
                                        <span class="dp-badge dp-badge-{{ $appeal->user->status }} mt-1">
                                            {{ ucfirst($appeal->user->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-break" style="max-width: 24rem;">{{ $appeal->message }}</td>
                                <td>
                                    <time datetime="{{ $appeal->created_at?->toIso8601String() }}">
                                        {{ $appeal->created_at?->format('Y-m-d H:i') ?? 'N/A' }}
                                    </time>
                                </td>
                                <td>
                                    @if ($appeal->status === 'pending')
                                        <span class="dp-badge dp-badge-pending">Pending</span>
                                    @elseif ($appeal->status === 'accepted')
                                        <span class="dp-badge bg-success-subtle text-success-emphasis">Accepted</span>
                                    @else
                                        <span class="dp-badge bg-secondary-subtle text-secondary-emphasis">Rejected</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($appeal->reviewed_at)
                                        <span class="d-block">{{ $appeal->reviewer?->name ?? 'Administrator' }}</span>
                                        <span class="dp-meta d-block">{{ $appeal->reviewed_at->format('Y-m-d H:i') }}</span>
                                    @else
                                        <span class="dp-meta">Not reviewed</span>
                                    @endif
                                    @if ($appeal->decision_reason)
                                        <span class="d-block small text-break mt-1">{{ $appeal->decision_reason }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($appeal->status === 'pending')
                                        <form
                                            method="POST"
                                            action="{{ route('admin.appeals.review', $appeal->id) }}"
                                            class="d-flex flex-column gap-2"
                                        >
                                            <x-csrf />
                                            <label class="form-label small mb-0" for="appeal-reason-{{ $appeal->id }}">
                                                Decision reason (optional)
                                            </label>
                                            <textarea
                                                id="appeal-reason-{{ $appeal->id }}"
                                                name="decision_reason"
                                                rows="2"
                                                maxlength="{{ \App\Models\AccountAppeal::MAX_DECISION_REASON_LENGTH }}"
                                                class="form-control form-control-sm"
                                            ></textarea>
                                            <div class="d-flex flex-wrap gap-1">
                                                <button type="submit" name="status" value="accepted" class="btn btn-sm btn-dp-primary">
                                                    Accept
                                                </button>
                                                <button type="submit" name="status" value="rejected" class="btn btn-sm btn-outline-secondary">
                                                    Reject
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
            {{ $appeals->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
