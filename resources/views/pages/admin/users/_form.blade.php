@php
    $isEdit = $user !== null;
    $hasOldInput = old('_token') !== null;
    $statusValue = $hasOldInput ? old('status') : ($user->status ?? 'active');
    $roleChecked = $hasOldInput ? (bool) old('is_admin') : $isAdmin;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.users.update', $user->id) : route('admin.users.store') }}"
    class="dp-form-card"
>
    <x-csrf />
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="admin-user-name" class="form-label">Name</label>
        <input
            id="admin-user-name"
            name="name"
            type="text"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $user->name ?? '') }}"
            maxlength="{{ \App\Models\User::MAX_NAME_LENGTH }}"
            required
            autofocus
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="admin-user-email" class="form-label">Email</label>
        <input
            id="admin-user-email"
            name="email"
            type="email"
            class="form-control @error('email') is-invalid @enderror"
            value="{{ old('email', $user->email ?? '') }}"
            maxlength="{{ \App\Models\User::MAX_EMAIL_LENGTH }}"
            required
        >
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="admin-user-contact" class="form-label">Contact details</label>
        <textarea
            id="admin-user-contact"
            name="contact_details"
            class="form-control @error('contact_details') is-invalid @enderror"
            rows="3"
            maxlength="{{ \App\Models\User::MAX_CONTACT_DETAILS_LENGTH }}"
            placeholder="Optional contact info (phone, Discord, portfolio URL)"
        >{{ old('contact_details', $user->contact_details ?? '') }}</textarea>
        @error('contact_details')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @if ($isSelf)
        <input type="hidden" name="status" value="active">
        <input type="hidden" name="is_admin" value="1">

        <div class="alert alert-info" role="note">
            <i class="bi bi-info-circle me-2"></i>
            You cannot suspend, ban or remove the administrator role from your own account.
        </div>
    @else
        <div class="mb-3">
            <label for="admin-user-status" class="form-label">Status</label>
            <select
                id="admin-user-status"
                name="status"
                class="form-select @error('status') is-invalid @enderror"
                required
            >
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($statusValue === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input
                id="admin-user-admin"
                name="is_admin"
                type="checkbox"
                class="form-check-input @error('is_admin') is-invalid @enderror"
                value="1"
                @checked($roleChecked)
            >
            <label class="form-check-label" for="admin-user-admin">Administrator account</label>
            <div class="form-text">Administrators can moderate campaigns, review reports and manage users.</div>
            @error('is_admin')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label for="admin-user-password" class="form-label">
                {{ $isEdit ? 'New password (optional)' : 'Password' }}
            </label>
            <input
                id="admin-user-password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
                autocomplete="new-password"
                @required(! $isEdit)
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="admin-user-password-confirmation" class="form-label">Confirm password</label>
            <input
                id="admin-user-password-confirmation"
                name="password_confirmation"
                type="password"
                class="form-control"
                maxlength="{{ \App\Models\User::MAX_PASSWORD_LENGTH }}"
                autocomplete="new-password"
                @required(! $isEdit)
            >
        </div>
    </div>

    @if ($isEdit)
        <p class="form-text mt-2 mb-0">
            Leave the password fields empty to keep the current password.
            Passwords must be at least 8 characters.
        </p>
    @else
        <p class="form-text mt-2 mb-0">Passwords must be at least 8 characters.</p>
    @endif

    <div class="dp-form-actions">
        <button type="submit" class="btn btn-dp-primary">
            {{ $isEdit ? 'Save changes' : 'Create user' }}
        </button>
        <a class="btn btn-outline-dp" href="{{ $isEdit ? route('admin.users.show', $user->id) : route('admin.users.index') }}">
            Cancel
        </a>
    </div>
</form>
