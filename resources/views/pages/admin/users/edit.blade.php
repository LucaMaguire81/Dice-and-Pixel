@extends('layouts.app')

@section('title', 'Edit ' . $user->name . ' | ' . config('app.name'))

@section('content')
{{-- Administer user accounts: edit an existing account --}}
<section id="admin-user-edit">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Edit user</h1>
            <p class="dp-lead mb-0">{{ $user->name }} · {{ $user->email }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dp" href="{{ route('admin.users.show', $user->id) }}">
                <i class="bi bi-eye me-1"></i>View account
            </a>
            <a class="btn btn-outline-dp" href="{{ route('admin.users.index') }}">
                <i class="bi bi-arrow-left me-1"></i>Back to users
            </a>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('pages.admin.users._form', [
        'user' => $user,
        'isSelf' => $isSelf,
        'isAdmin' => $isAdmin,
        'statuses' => $statuses,
    ])

    <div class="card dp-card mt-4">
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
</section>
@endsection
