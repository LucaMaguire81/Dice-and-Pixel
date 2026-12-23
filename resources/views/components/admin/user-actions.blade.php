{{--
    US44: the block, unblock and delete controls for one account.

    The two states the buttons depend on live on the User model
    (isAnonymised, canBeUnblocked), so the component needs no @php block.
--}}
@props(['user', 'isSelf' => false, 'compact' => false])

<div class="d-flex flex-wrap gap-1 align-items-center">
    @if ($isSelf)
        <span class="badge text-bg-info">Your account</span>
    @elseif ($user->isAnonymised())
        <span class="badge text-bg-secondary">Anonymised</span>
    @else
        @if ($user->status === 'active')
            <form
                method="POST"
                action="{{ route('admin.users.block', $user->id) }}"
                data-confirm-title="Block user?"
                data-confirm-message="Blocking suspends the account immediately. The user keeps their content and can be unblocked later."
                data-confirm-button="Block User"
            >
                <x-csrf />
                <button type="submit" class="{{ $compact ? 'btn btn-sm' : 'btn' }} btn-outline-warning">
                    <i class="bi bi-slash-circle me-1"></i>Block
                </button>
            </form>
        @elseif ($user->canBeUnblocked())
            <form method="POST" action="{{ route('admin.users.unblock', $user->id) }}">
                <x-csrf />
                <button type="submit" class="{{ $compact ? 'btn btn-sm' : 'btn' }} btn-outline-success">
                    <i class="bi bi-check-circle me-1"></i>Unblock
                </button>
            </form>
        @endif

        <form
            method="POST"
            action="{{ route('admin.users.delete', $user->id) }}"
            data-confirm-title="Delete user?"
            data-confirm-message="The account will be anonymised and banned. Campaigns, contributions, comments, reports and other shared content are preserved."
            data-confirm-button="Delete User"
        >
            <x-csrf />
            @method('DELETE')
            <button type="submit" class="{{ $compact ? 'btn btn-sm' : 'btn' }} btn-outline-danger">
                <i class="bi bi-trash me-1"></i>Delete
            </button>
        </form>
    @endif
</div>
