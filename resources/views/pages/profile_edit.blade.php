@extends('layouts.app')

@section('title', 'Edit Profile | ' . config('app.name'))

@section('content')
{{-- US29 / R107 / R108 / UI20: Edit User Profile Form: US06 guided fields --}}
<section id="edit-profile">
    <header class="dp-page-header">
        <h1>Edit Profile</h1>
        <p class="dp-lead">Update your public profile and how the community can reach you.</p>
    </header>

    <x-form.summary title="Your profile was not saved yet. Check the details below." />

    <form method="POST" action="{{ route('users.update', $profileUser->id) }}" enctype="multipart/form-data" class="dp-form-card" data-guided-form novalidate>
        <x-csrf />
        @method('PUT')

        @if ($profileUser->photoUrl())
            <div class="dp-current-photo">
                <img
                    class="profile-avatar"
                    src="{{ $profileUser->photoUrl() }}"
                    alt="{{ $profileUser->name }} current profile photo"
                >
                <div class="form-check">
                    <input id="remove_photo" name="remove_photo" type="checkbox" class="form-check-input" value="1" @checked(old('remove_photo'))>
                    <label class="form-check-label" for="remove_photo">Remove current profile photo</label>
                </div>
            </div>
        @endif

        <x-form.field
            name="name"
            label="Name"
            :value="old('name', $profileUser->name)"
            placeholder="Your display name"
            help="Shown on your profile, comments and contributions (max {{ \App\Models\User::MAX_NAME_LENGTH }} characters)."
            maxlength="{{ \App\Models\User::MAX_NAME_LENGTH }}"
            autocomplete="name"
            autofocus
            required
        />

        <x-form.field
            name="contact_details"
            as="textarea"
            label="Contact details"
            :value="old('contact_details', $profileUser->contact_details)"
            placeholder="Optional contact info (e.g. phone, Discord, portfolio URL)"
            help="Optional and public. Leave it empty to hide your contact details."
            rows="3"
            maxlength="{{ \App\Models\User::MAX_CONTACT_DETAILS_LENGTH }}"
            data-char-counter="contact-details-char-count"
            described-by="contact-details-char-count"
        />
        <div class="d-flex justify-content-end mt-1">
            <span id="contact-details-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('contact_details', $profileUser->contact_details)) }} / {{ \App\Models\User::MAX_CONTACT_DETAILS_LENGTH }}</span>
        </div>

        <x-form.field
            name="photo"
            type="file"
            label="Profile photo"
            help="JPG, PNG, WebP or GIF up to 2 MB. A square image works best."
            accept="image/jpeg,image/png,image/webp,image/gif"
        />

        <div class="dp-form-actions">
            <button type="submit" class="btn btn-dp-primary">Save Changes</button>
            <a class="btn btn-outline-dp" href="{{ route('users.show', $profileUser->id) }}">Cancel</a>
        </div>
    </form>
</section>

<section id="delete-account" class="dp-form-card dp-danger-card" aria-labelledby="delete-account-title">
    <h2 id="delete-account-title" class="h4 dp-danger-title mb-2">
        <i class="bi bi-exclamation-triangle me-2"></i>Delete Account
    </h2>
    <p class="text-body-secondary mb-3">
        Deleting your account permanently removes your personal details, follows, and notifications.
        Your active campaigns will be archived, your contributions will remain anonymized, and your past
        comments will be attributed to <strong>Deleted user</strong>. This action cannot be undone.
    </p>

    @error('delete_account')
        <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
    @enderror

    <form
        method="POST"
        action="{{ route('users.destroy', $profileUser->id) }}"
        data-confirm-title="Delete your account?"
        data-confirm-message="Your profile data will be erased, active campaigns will be archived, and contributions will be anonymized. This cannot be undone."
        data-confirm-button="Delete Account"
    >
        <x-csrf />
        @method('DELETE')

        @if ($profileUser->password_hash !== null)
            <div class="mb-3">
                <label for="current_password" class="form-label">Current Password</label>
                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    class="form-control @error('current_password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                >
                <div class="form-text">Enter your current password to confirm account deletion.</div>
                @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        @endif

        <div class="form-check mb-3">
            <input
                id="confirm_delete"
                type="checkbox"
                name="confirm_delete"
                value="1"
                class="form-check-input @error('confirm_delete') is-invalid @enderror"
                required
                @checked(old('confirm_delete'))
            >
            <label for="confirm_delete" class="form-check-label">
                I understand that my account will be permanently deleted and cannot be recovered.
            </label>
            @error('confirm_delete')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="dp-form-actions">
            <button type="submit" class="btn btn-danger">
                <i class="bi bi-trash me-1"></i>Delete Account
            </button>
        </div>
    </form>
</section>
@endsection
