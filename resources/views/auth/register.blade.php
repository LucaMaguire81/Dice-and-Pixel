@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
<div class="dp-form-card dp-auth-card">
    <div class="text-center mb-4">
        <div class="dp-team-avatar mx-auto"><i class="bi bi-person-plus"></i></div>
        <h1 class="h3 mb-1">Create your account</h1>
        <p class="dp-meta mb-0">Join the community and back the next great indie game.</p>
    </div>

    <x-form.summary title="We could not create your account yet. Check the details below." />

    <form method="POST" action="{{ route('register') }}" data-guided-form novalidate>
        <x-csrf />

        <x-form.field
            name="name"
            label="Name"
            placeholder="e.g. Alex Mercer"
            help="This is the name other backers and creators will see."
            maxlength="{{ \App\Models\User::MAX_NAME_LENGTH }}"
            autocomplete="name"
            autofocus
            required
        />

        <x-form.field
            name="email"
            type="email"
            label="E-mail address"
            placeholder="you@example.com"
            help="Used to sign in and receive notifications; never shown publicly."
            maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
            autocomplete="email"
            inputmode="email"
            required
        />

        <x-form.field
            name="password"
            type="password"
            label="Password"
            placeholder="At least 8 characters"
            help="Use 8 or more characters and avoid a password you use elsewhere."
            minlength="8"
            maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
            autocomplete="new-password"
            required
        />

        <x-form.field
            name="password_confirmation"
            type="password"
            label="Confirm password"
            placeholder="Type the password again"
            help="Type the same password so we can catch typos."
            minlength="8"
            maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
            autocomplete="new-password"
            required
        />

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dp-primary">Register</button>
            <a class="btn btn-outline-dp" href="{{ route('login') }}">Login</a>
        </div>
    </form>

    {{-- US03: sign up through the Google OAuth API. --}}
    <div class="d-flex align-items-center gap-2 my-4">
        <hr class="flex-grow-1 m-0">
        <span class="dp-meta">or</span>
        <hr class="flex-grow-1 m-0">
    </div>

    <a class="btn btn-outline-dp w-100" href="{{ route('auth.google.redirect') }}" rel="nofollow">
        <i class="bi bi-google me-2" aria-hidden="true"></i>Sign up with Google
    </a>
    <p class="dp-meta mt-2 mb-0">
        Google shares your name, e-mail and profile picture, so there is no password to remember.
    </p>
</div>
@endsection
