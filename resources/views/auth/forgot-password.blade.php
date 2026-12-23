@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="dp-form-card dp-auth-card">
    <div class="text-center mb-4">
        <div class="dp-team-avatar mx-auto"><i class="bi bi-key"></i></div>
        <h1 class="h3 mb-1">Forgot your password?</h1>
        <p class="dp-meta mb-0">Enter your e-mail address and we will send you a reset link.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}">
        <x-csrf />

        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
                required
                autofocus
                inputmode="email"
                autocomplete="email"
            >
            @error('email')
                <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dp-primary">Send reset link</button>
            <a class="btn btn-outline-dp" href="{{ route('login') }}">Back to login</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success mt-3 mb-0" role="status">{{ session('status') }}</div>
        @endif
    </form>
</div>
@endsection
