@extends('layouts.app')

@section('title', 'Manage Campaigns | ' . config('app.name'))

@section('content')
{{-- US41 / R502-R504 / UI15: Campaign moderation --}}
<section id="admin-campaigns">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Manage campaigns</h1>
            <p class="dp-lead mb-0">
                Approve, suspend, archive or remove campaigns. Suspension invalidates contributions but keeps them visible.
            </p>
        </div>
        <a class="btn btn-outline-dp" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
        </a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <form id="admin-campaigns-filter" class="dp-search-form mb-4" method="GET" action="{{ route('admin.campaigns.index') }}" data-ajax-filter-form data-ajax-filter-target="admin-campaigns-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-6 col-lg-4">
                <label for="admin-filter-status" class="form-label">Status</label>
                <select id="admin-filter-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.campaigns.index') }}" data-ajax-filter-reset data-ajax-filter-reset-static>Reset</a>
            </div>
        </div>
    </form>

    <div id="admin-campaigns-results" aria-live="polite">

    <p class="dp-meta">
        Showing {{ $campaigns->firstItem() ?? 0 }}-{{ $campaigns->lastItem() ?? 0 }}
        of {{ number_format($campaigns->total()) }} campaigns
    </p>

    @if ($campaigns->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            <p class="mb-0">No campaigns match the selected filter.</p>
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
                            <th scope="col">Status</th>
                            <th scope="col">Goal</th>
                            <th scope="col">Raised</th>
                            <th scope="col">Backers</th>
                            <th scope="col">Deadline</th>
                            <th scope="col">Moderation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td>
                                    <span class="fw-semibold">{{ $campaign->title }}</span>
                                    @unless ($campaign->is_opening_fee_paid)
                                        <span class="badge text-bg-warning ms-1" title="Opening fee not paid">Unpaid</span>
                                    @endunless
                                </td>
                                <td>{{ $campaign->creator?->name ?? 'N/A' }}</td>
                                <td>{{ $campaign->category?->name ?? 'N/A' }}</td>
                                <td>
                                    <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                                </td>
                                <td>{{ number_format((float) $campaign->goal, 2) }} EUR</td>
                                <td>{{ number_format((float) ($campaign->raised ?? 0), 2) }} EUR</td>
                                <td>{{ number_format((int) ($campaign->backers_count ?? 0)) }}</td>
                                <td>{{ $campaign->deadlineLabel() }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        @if ($campaign->status !== 'active')
                                            {{-- Approve only when the opening fee has been paid. --}}
                                            <form method="POST" action="{{ route('admin.campaigns.status', $campaign->id) }}">
                                                <x-csrf />
                                                @method('PUT')
                                                <input type="hidden" name="status" value="active">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-success"
                                                    @disabled(! $campaign->is_opening_fee_paid)
                                                    title="{{ $campaign->is_opening_fee_paid ? 'Approve campaign' : 'Opening fee must be paid before activation' }}"
                                                >Approve</button>
                                            </form>
                                        @endif

                                        @if ($campaign->status !== 'suspended')
                                            <form method="POST" action="{{ route('admin.campaigns.status', $campaign->id) }}" class="d-flex gap-1">
                                                <x-csrf />
                                                @method('PUT')
                                                <input type="hidden" name="status" value="suspended">
                                                <input
                                                    type="text"
                                                    name="reason"
                                                    class="form-control form-control-sm"
                                                    style="min-width: 9rem;"
                                                    maxlength="{{ \App\Http\Controllers\AdminController::MAX_MODERATION_REASON_LENGTH }}"
                                                    placeholder="Reason (optional)"
                                                    title="Optional: explain why the campaign is being suspended. Shown to the creator."
                                                    aria-label="Suspension reason for {{ $campaign->title }}"
                                                >
                                                <button type="submit" class="btn btn-sm btn-warning">Suspend</button>
                                            </form>
                                        @endif

                                        @if ($campaign->status !== 'archived')
                                            <form method="POST" action="{{ route('admin.campaigns.status', $campaign->id) }}">
                                                <x-csrf />
                                                @method('PUT')
                                                <input type="hidden" name="status" value="archived">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Archive</button>
                                            </form>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route('admin.campaigns.delete', $campaign->id) }}"
                                            data-confirm-title="Remove campaign?"
                                            data-confirm-message="Campaigns with contributions are suspended instead of deleted. Campaigns without contributions are permanently removed."
                                            data-confirm-button="Remove Campaign"
                                        >
                                            <x-csrf />
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>

                                        @if (in_array($campaign->status, ['active', 'successful', 'unsuccessful'], true))
                                            <a class="btn btn-sm btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">View</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $campaigns->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
