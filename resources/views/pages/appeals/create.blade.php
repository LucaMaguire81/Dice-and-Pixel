@extends('layouts.app')

@section('title', 'Appeal a suspension')

@section('content')
{{-- US07: public appeal form, available without logging in --}}
<section id="account-appeal" class="dp-form-card mx-auto">
    <header class="text-center mb-4">
        <div class="dp-team-avatar mx-auto"><i class="bi bi-shield-exclamation"></i></div>
        <h1 class="h3 mb-1">Appeal a suspension</h1>
        <p class="dp-meta mb-0">
            If your account was suspended or banned, you can ask an administrator to review it.
        </p>
    </header>

    <div class="alert alert-info" role="note">
        <i class="bi bi-info-circle me-2"></i>
        Use the e-mail address of the blocked account. Only suspended or banned accounts can appeal,
        and each account may have one pending appeal at a time.
    </div>

    <form method="POST" action="{{ route('appeals.store') }}">
        <x-csrf />

        <div class="mb-3">
            <label for="appeal-email" class="form-label">Account e-mail</label>
            <input
                id="appeal-email"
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
                <div id="appeal-email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="appeal-message" class="form-label">Why should the account be unblocked?</label>
            <textarea
                id="appeal-message"
                name="message"
                rows="6"
                class="form-control @error('message') is-invalid @enderror"
                maxlength="{{ \App\Models\AccountAppeal::MAX_MESSAGE_LENGTH }}"
                required
            >{{ old('message') }}</textarea>
            @error('message')
                <div id="appeal-message-error" class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
            <div class="form-text">Between 10 and {{ number_format(\App\Models\AccountAppeal::MAX_MESSAGE_LENGTH) }} characters.</div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dp-primary">Submit appeal</button>
            <a class="btn btn-outline-dp" href="{{ route('login') }}">Back to sign in</a>
        </div>
    </form>
</section>
@endsection
