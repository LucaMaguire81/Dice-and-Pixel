@extends('layouts.app')

@section('title', 'Create User | ' . config('app.name'))

@section('content')
{{-- Administer user accounts: create a new account --}}
<section id="admin-user-create">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Create user</h1>
            <p class="dp-lead mb-0">Create a platform account and optionally grant administrator access.</p>
        </div>
        <a class="btn btn-outline-dp" href="{{ route('admin.users.index') }}">
            <i class="bi bi-arrow-left me-1"></i>Back to users
        </a>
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
        'user' => null,
        'isSelf' => false,
        'isAdmin' => false,
        'statuses' => $statuses,
    ])
</section>
@endsection
