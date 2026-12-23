@extends('layouts.app')

@section('title', 'Edit Campaign | ' . config('app.name'))

@section('content')
{{-- US32 (R303 / UI13): Edit Campaign Form: US06 guided fields --}}
<section id="edit-campaign">
    <header class="dp-page-header">
        <h1>Edit Campaign</h1>
        <p class="dp-lead">Keep your campaign page accurate and up to date.</p>
    </header>

    <x-form.summary title="Your changes were not saved yet. Check the highlighted fields." />

    @php($fundingLocked = $hasContributions || $campaign->fundingPeriodEnded())
    @if ($hasContributions)
        <div class="alert alert-warning" role="note">
            This campaign already has contributions. Its funding goal and deadline cannot be modified.
        </div>
    @elseif ($fundingLocked)
        <div class="alert alert-warning" role="note">This campaign has ended. Its funding goal and deadline cannot be modified.</div>
    @endif

    <form method="POST" action="{{ route('campaigns.update', $campaign->id) }}" enctype="multipart/form-data" class="dp-form-card" data-guided-form novalidate>
        <x-csrf />
        @method('PUT')

        <x-form.field
            name="title"
            label="Title"
            placeholder="e.g. Moonlit Manor"
            help="A clear, memorable game name (max {{ \App\Models\Campaign::MAX_TITLE_LENGTH }} characters)."
            value="{{ old('title', $campaign->title) }}"
            maxlength="{{ \App\Models\Campaign::MAX_TITLE_LENGTH }}"
            autocomplete="off"
            autofocus
            required
        />

        <x-form.field
            name="category_id"
            as="select"
            label="Category"
            help="Pick the genre that best matches your game."
            required
        >
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $campaign->category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </x-form.field>

        <div class="row g-3">
            <div class="col-md-6">
                <x-form.field
                    name="goal"
                    type="number"
                    label="Funding goal (EUR)"
                    placeholder="e.g. 5000.00"
                    help="{{ $fundingLocked ? 'Funding is locked.' : 'At least 0.01 EUR. Locked after the first contribution.' }}"
                    value="{{ $fundingLocked ? $campaign->goal : old('goal', $campaign->goal) }}"
                    step="0.01"
                    min="0.01"
                    max="{{ \App\Models\Campaign::MAX_GOAL }}"
                    inputmode="decimal"
                    :readonly="$fundingLocked"
                    required
                />
            </div>

            <div class="col-md-6">
                <x-form.field
                    name="deadline"
                    type="date"
                    label="Last day to support"
                    help="{{ $fundingLocked ? 'Funding is locked.' : 'Choose today or a later date. Closes at midnight in Lisbon after the selected day, up to '.\App\Models\Campaign::MAX_DEADLINE_YEARS.' years ahead.' }}"
                    value="{{ $fundingLocked ? $campaign->lastSupportDate() : old('deadline', $campaign->lastSupportDate()) }}"
                    :min="$fundingLocked ? null : now(\App\Models\Campaign::DEADLINE_TIMEZONE)->toDateString()"
                    :max="$fundingLocked ? null : now(\App\Models\Campaign::DEADLINE_TIMEZONE)->addYears(\App\Models\Campaign::MAX_DEADLINE_YEARS)->toDateString()"
                    :readonly="$fundingLocked"
                    required
                />
            </div>
        </div>

        <x-campaign-cover-field :cover-url="$campaign->coverUrl()" />

        <x-form.field
            name="description"
            as="textarea"
            label="Description"
            placeholder="What is the game about? Mention its genre, current progress and how the funding will be used."
            help="Keep backers up to date (max {{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }} characters)."
            rows="5"
            maxlength="{{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }}"
            data-char-counter="description-char-count"
            described-by="description-char-count"
            required
        />
        <div class="d-flex justify-content-end mt-1">
            <span id="description-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('description', $campaign->description)) }} / {{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }}</span>
        </div>

        <div class="dp-form-actions">
            <button type="submit" class="btn btn-dp-primary">Save Changes</button>
            @if (! in_array($campaign->status, ['archived', 'suspended'], true))
                <a class="btn btn-outline-dp" href="{{ route('campaigns.media.index', $campaign->id) }}">
                    <i class="bi bi-images me-1" aria-hidden="true"></i>Manage Media
                </a>
            @endif
            <a class="btn btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">Cancel</a>
            <a class="btn btn-link" href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a>
        </div>
    </form>
</section>
@endsection
