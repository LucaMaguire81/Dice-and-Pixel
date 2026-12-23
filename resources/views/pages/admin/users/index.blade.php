@extends('layouts.app')

@section('title', 'Manage Users | ' . config('app.name'))

@section('content')
{{-- Administer user accounts: search, view, edit and create --}}
<section id="admin-users">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Manage users</h1>
            <p class="dp-lead mb-0">
                Search, inspect and administer user accounts. Status changes take effect immediately.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('admin.users.create') }}">
                <i class="bi bi-person-plus me-1"></i>Create user
            </a>
            <a class="btn btn-outline-dp" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <form id="admin-users-filter" class="dp-search-form mb-4" method="GET" action="{{ route('admin.users.index') }}" data-ajax-filter-form data-ajax-filter-target="admin-users-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="admin-users-q" class="form-label">Name or email</label>
                <input
                    id="admin-users-q"
                    name="q"
                    type="search"
                    class="form-control"
                    value="{{ $q }}"
                    maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
                    placeholder="Search by name or email"
                >
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <label for="admin-users-status" class="form-label">Status</label>
                <select id="admin-users-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label for="admin-users-role" class="form-label">Role</label>
                <select id="admin-users-role" name="role" class="form-select">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected($selectedRole === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filters</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}" data-ajax-filter-reset data-ajax-filter-reset-static>Reset</a>
            </div>
        </div>
    </form>

    <div id="admin-users-results" aria-live="polite">

    <p class="dp-meta">
        Showing {{ $users->firstItem() ?? 0 }}-{{ $users->lastItem() ?? 0 }}
        of {{ number_format($users->total()) }} users
    </p>

    @if ($users->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-people fs-3 d-block mb-2"></i>
            <p class="mb-0">No users match the selected filters.</p>
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table role="table" class="table dp-mobile-table table-hover align-middle mb-0">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col">User</th>
                            <th role="columnheader" scope="col">Role</th>
                            <th role="columnheader" scope="col">Status</th>
                            <th role="columnheader" scope="col">Campaigns</th>
                            <th role="columnheader" scope="col">Contributions</th>
                            <th role="columnheader" scope="col">Joined</th>
                            <th role="columnheader" scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($users as $user)
                            @php($isAdminRow = (bool) ($user->is_admin ?? false))
                            <tr role="row">
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">User</span>
                                    <div class="dp-mobile-cell-value">
                                        <span class="fw-semibold d-block">{{ $user->name }}</span>
                                        <span class="dp-meta">{{ $user->email }}</span>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Role</span>
                                    <div class="dp-mobile-cell-value">
                                        @if ($isAdminRow)
                                            <span class="badge text-bg-primary">Administrator</span>
                                        @else
                                            <span class="badge text-bg-secondary">User</span>
                                        @endif
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Status</span>
                                    <div class="dp-mobile-cell-value"><span class="badge text-bg-{{ $user->statusBadgeClass() }}">{{ ucfirst($user->status) }}</span></div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Campaigns</span>
                                    <div class="dp-mobile-cell-value">{{ number_format((int) $user->campaigns_count) }}</div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Contributions</span>
                                    <div class="dp-mobile-cell-value">{{ number_format((int) $user->contributions_count) }}</div>
                                </td>
                                <td role="cell">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Joined</span>
                                    <div class="dp-mobile-cell-value">{{ $user->created_at?->format('Y-m-d') ?? 'N/A' }}</div>
                                </td>
                                <td role="cell" class="text-end">
                                    <span class="dp-mobile-cell-label" aria-hidden="true">Actions</span>
                                    <div class="dp-mobile-cell-value">
                                        <div class="d-flex flex-wrap justify-content-end gap-1">
                                            <a class="btn btn-sm btn-outline-dp" href="{{ route('admin.users.show', $user->id) }}">
                                                <i class="bi bi-eye me-1"></i>View
                                            </a>
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.users.edit', $user->id) }}">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </a>
                                            <x-admin.user-actions
                                                :user="$user"
                                                :is-self="$user->id === auth()->id()"
                                                compact
                                            />
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
