@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="dp-form-card dp-auth-card">
    <div class="text-center mb-4">
        <div class="dp-team-avatar mx-auto"><i class="bi bi-box-arrow-in-right"></i></div>
        <h1 class="h3 mb-1">Welcome back</h1>
        <p class="dp-meta mb-0">Sign in to support campaigns and follow their progress.</p>
    </div>

    <x-form.summary title="We could not sign you in. Check the details below." />

    <form method="POST" action="{{ route('login') }}" data-guided-form novalidate>
        <x-csrf />

        <x-form.field
            name="email"
            type="email"
            label="E-mail"
            placeholder="you@example.com"
            help="Use the e-mail address you registered with."
            maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
            inputmode="email"
            autocomplete="email"
            autofocus
            required
        />

        <div class="d-flex justify-content-end">
            <a class="small mb-1" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <x-form.field
            name="password"
            type="password"
            label="Password"
            placeholder="Your password"
            help="Did you forget it? Use the recovery link above."
            maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
            autocomplete="current-password"
            required
        />

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dp-primary">Login</button>
            <a class="btn btn-outline-dp" href="{{ route('register') }}">Register</a>
        </div>

        <p class="dp-meta mt-3 mb-0">
            Account suspended or banned?
            <a href="{{ route('appeals.create') }}">Submit an appeal</a>.
        </p>

        @if (session('status'))
            <div class="alert alert-success mt-3 mb-0" role="status">{{ session('status') }}</div>
        @endif
    </form>

    {{-- US04: sign in through the Google OAuth API. --}}
    <div class="d-flex align-items-center gap-2 my-4">
        <hr class="flex-grow-1 m-0">
        <span class="dp-meta">or</span>
        <hr class="flex-grow-1 m-0">
    </div>

    <a class="btn btn-outline-dp w-100" href="{{ route('auth.google.redirect') }}" rel="nofollow">
        <i class="bi bi-google me-2" aria-hidden="true"></i>Sign in with Google
    </a>
    <p class="dp-meta mt-2 mb-0">
        Google confirms your e-mail address, so there is no password to type.
    </p>
</div>
@endsection
