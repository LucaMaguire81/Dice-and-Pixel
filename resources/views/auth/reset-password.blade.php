@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<div class="dp-form-card dp-auth-card">
    <div class="text-center mb-4">
        <div class="dp-team-avatar mx-auto"><i class="bi bi-shield-lock"></i></div>
        <h1 class="h3 mb-1">Reset password</h1>
        <p class="dp-meta mb-0">Choose a new password for your Dice &amp; Pixel account.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}">
        <x-csrf />

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $email) }}"
                maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
                required
                inputmode="email"
                autocomplete="email"
            >
            @error('email')
                <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">New password</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                minlength="8"
                maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
                required
                autofocus
                autocomplete="new-password"
            >
            @error('password')
                <div id="password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password-confirm" class="form-label">Confirm password</label>
            <input
                id="password-confirm"
                name="password_confirmation"
                type="password"
                class="form-control"
                minlength="8"
                maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dp-primary">Reset password</button>
            <a class="btn btn-outline-dp" href="{{ route('login') }}">Back to login</a>
        </div>
    </form>
</div>
@endsection
