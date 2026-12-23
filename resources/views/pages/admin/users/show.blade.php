@extends('layouts.app')

@section('title', $user->name . ' | ' . config('app.name'))

@section('content')
{{-- Administer user accounts: account details and activity --}}
<section id="admin-user">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">{{ $user->name }}</h1>
            <p class="dp-lead mb-0">{{ $user->email }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('admin.users.edit', $user->id) }}">
                <i class="bi bi-pencil me-1"></i>Edit account
            </a>
            <a class="btn btn-outline-dp" href="{{ route('admin.users.index') }}">
                <i class="bi bi-arrow-left me-1"></i>Back to users
            </a>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <div class="card dp-card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h5 mb-1">Account actions</h2>
                <p class="dp-meta mb-0">
                    Block abusive accounts, restore access, or anonymise an account while preserving shared content.
                </p>
            </div>
            <x-admin.user-actions :user="$user" :is-self="$isSelf" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card dp-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if ($user->photoUrl())
                            <img
                                class="profile-avatar"
                                src="{{ $user->photoUrl() }}"
                                alt="{{ $user->name }} profile photo"
                            >
                        @else
                            <div class="dp-team-avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                        @endif
                        <div>
                            <h2 class="h5 mb-1">{{ $user->name }}</h2>
                            <div class="d-flex flex-wrap gap-1">
                                @if ($isAdmin)
                                    <span class="badge text-bg-primary">Administrator</span>
                                @else
                                    <span class="badge text-bg-secondary">User</span>
                                @endif
                                <span class="badge text-bg-{{ $user->statusBadgeClass() }}">{{ ucfirst($user->status) }}</span>
                                @if ($isSelf)
                                    <span class="badge text-bg-info">Your account</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8 text-break">{{ $user->email }}</dd>

                        <dt class="col-sm-4">Contact details</dt>
                        <dd class="col-sm-8 text-break">{{ $user->contact_details ?: 'N/A' }}</dd>

                        <dt class="col-sm-4">Registered</dt>
                        <dd class="col-sm-8">{{ $user->created_at?->format('Y-m-d H:i') ?? 'N/A' }}</dd>

                        <dt class="col-sm-4">Account ID</dt>
                        <dd class="col-sm-8">{{ $user->id }}</dd>

                        <dt class="col-sm-4">Authentication</dt>
                        <dd class="col-sm-8">
                            @if ($user->google_id)
                                Google account
                            @elseif ($user->password_hash)
                                Password
                            @else
                                No credentials
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="row row-cols-1 row-cols-sm-2 g-3">
                <div class="col">
                    <div class="card dp-card h-100">
                        <div class="card-body">
                            <p class="dp-meta mb-1">Campaigns created</p>
                            <p class="display-6 mb-0">{{ number_format($counts['campaigns']) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card dp-card h-100">
                        <div class="card-body">
                            <p class="dp-meta mb-1">Contributions</p>
                            <p class="display-6 mb-0">{{ number_format($counts['contributions']) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card dp-card h-100">
                        <div class="card-body">
                            <p class="dp-meta mb-1">Campaigns followed</p>
                            <p class="display-6 mb-0">{{ number_format($counts['follows']) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card dp-card h-100">
                        <div class="card-body">
                            <p class="dp-meta mb-1">Reports submitted</p>
                            <p class="display-6 mb-0">{{ number_format($counts['reports']) }}</p>
                        </div>
                    </div>
                </div>
                @if ($isAdmin)
                    <div class="col">
                        <div class="card dp-card h-100">
                            <div class="card-body">
                                <p class="dp-meta mb-1">Categories administered</p>
                                <p class="display-6 mb-0">{{ number_format($counts['categories']) }}</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
