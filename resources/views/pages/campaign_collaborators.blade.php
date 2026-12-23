@extends('layouts.app')

@section('title', 'Collaborators: ' . $campaign->title . ' | ' . config('app.name'))

@section('content')
{{-- US39: Manage collaborators on a campaign --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Collaborators</li>
    </ol>
</nav>

<section id="campaign-collaborators">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="mb-0">Campaign Collaborators</h1>
                <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
            </div>
            <p class="dp-lead mb-0">
                Co-creators for <strong>{{ $campaign->title }}</strong> can edit campaign details, post updates, manage media, and view backers.
            </p>
        </div>
        <a class="btn btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">Back to Campaign</a>
    </header>

    @if (! in_array($campaign->status, ['archived', 'suspended'], true))
        <x-form.summary title="Could not add collaborator. Check the e-mail address below." />

        <form method="POST" action="{{ route('campaigns.collaborators.store', $campaign->id) }}" class="dp-form-card mb-4" data-guided-form novalidate>
            <x-csrf />

            <h2 class="h5 mb-3"><i class="bi bi-person-plus me-2 text-primary" aria-hidden="true"></i>Add Collaborator</h2>

            <x-form.field
                name="email"
                type="email"
                id="collaborator-email"
                label="Collaborator e-mail"
                placeholder="e.g. creator2@diceandpixel.pt"
                help="Enter the registered e-mail address of an active user to invite them as a co-creator."
                required
            />

            <button type="submit" class="btn btn-dp-primary">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Collaborator
            </button>
        </form>
    @else
        <div class="alert alert-secondary mb-4" role="note">
            Collaborators cannot be added or changed while this campaign is {{ $campaign->status }}.
        </div>
    @endif

    <h2 class="dp-section-title">Current Collaborators ({{ $collaborators->count() }})</h2>

    @if ($collaborators->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-people fs-3 d-block mb-2" aria-hidden="true"></i>
            <p class="mb-0">No collaborators have been added to this campaign yet.</p>
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Collaborator</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($collaborators as $collaborator)
                            <tr>
                                <td>
                                    <a href="{{ route('users.show', $collaborator->id) }}" class="fw-semibold">{{ $collaborator->name }}</a>
                                </td>
                                <td>{{ $collaborator->email }}</td>
                                <td>
                                    <form
                                        method="POST"
                                        action="{{ route('campaigns.collaborators.destroy', [$campaign->id, $collaborator->id]) }}"
                                        data-confirm-title="Remove collaborator?"
                                        data-confirm-message="{{ $collaborator->name }} will no longer be able to edit or manage this campaign."
                                        data-confirm-button="Remove Collaborator"
                                    >
                                        <x-csrf />
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
@endsection
