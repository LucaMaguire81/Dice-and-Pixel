@extends('layouts.app')

@section('title', 'Create Campaign | ' . config('app.name'))

@section('content')
{{-- US21 (R301 / UI13): Create Campaign Form: US06 guided fields --}}
<section id="create-campaign">
    <header class="dp-page-header">
        <h1>Create Campaign</h1>
        <p class="dp-lead">Tell the community about your game and set the funding goal that will make it happen.</p>
    </header>
    <x-creator-navigation />

    <x-form.summary title="Your campaign was not created yet. Check the highlighted fields." />

    <form method="POST" action="{{ route('campaigns.store') }}" enctype="multipart/form-data" class="dp-form-card" data-guided-form novalidate>
        <x-csrf />

        <x-form.field
            name="title"
            label="Title"
            placeholder="e.g. Moonlit Manor"
            help="A clear, memorable game name (max {{ \App\Models\Campaign::MAX_TITLE_LENGTH }} characters)."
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
            <option value="" disabled @selected(! old('category_id'))>Select a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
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
                    help="At least 0.01 EUR. You can only change it until the first contribution."
                    step="0.01"
                    min="0.01"
                    max="{{ \App\Models\Campaign::MAX_GOAL }}"
                    inputmode="decimal"
                    required
                />
            </div>

            <div class="col-md-6">
                <x-form.field
                    name="deadline"
                    type="date"
                    label="Last day to support"
                    help="Choose today or a later date. Closes at midnight in Lisbon after the selected day, up to {{ \App\Models\Campaign::MAX_DEADLINE_YEARS }} years ahead."
                    min="{{ now(\App\Models\Campaign::DEADLINE_TIMEZONE)->toDateString() }}"
                    max="{{ now(\App\Models\Campaign::DEADLINE_TIMEZONE)->addYears(\App\Models\Campaign::MAX_DEADLINE_YEARS)->toDateString() }}"
                    required
                />
            </div>
        </div>

        <x-campaign-cover-field />

        <x-form.field
            name="description"
            as="textarea"
            label="Description"
            placeholder="What is the game about? Mention its genre, current progress and how the funding will be used."
            help="Aim for a few paragraphs (max {{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }} characters)."
            rows="5"
            maxlength="{{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }}"
            data-char-counter="description-char-count"
            described-by="description-char-count"
            required
        />
        <div class="d-flex justify-content-end mt-1">
            <span id="description-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('description', '')) }} / {{ \App\Models\Campaign::MAX_DESCRIPTION_LENGTH }}</span>
        </div>

        {{-- Opening fee must be paid before activating the campaign --}}
        <div class="form-check mb-3">
            <input
                type="checkbox"
                name="pay_opening_fee"
                value="1"
                class="form-check-input @error('pay_opening_fee') is-invalid @enderror"
                id="pay_opening_fee"
                @checked(old('pay_opening_fee', ! $errors->any()))
                aria-describedby="pay_opening_fee-help{{ $errors->has('pay_opening_fee') ? ' pay_opening_fee-error' : '' }}"
                @error('pay_opening_fee') aria-invalid="true" @enderror
                required
            >
            <label class="form-check-label" for="pay_opening_fee">Confirm campaign opening fee payment</label>
            <div id="pay_opening_fee-help" class="form-text">
                The campaign is only published once the opening fee is confirmed.
                5% of goal (min {{ number_format(\App\Models\Campaign::OPENING_FEE_MIN, 2) }} EUR, max {{ number_format(\App\Models\Campaign::OPENING_FEE_MAX, 2) }} EUR);
                estimated fee: <strong id="opening-fee-preview">{{ number_format(\App\Models\Campaign::calculateOpeningFee((float) old('goal', 0)), 2) }} EUR</strong>.
            </div>
            @error('pay_opening_fee')
                <div id="pay_opening_fee-error" class="invalid-feedback d-block" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="dp-form-actions">
            <button type="submit" class="btn btn-dp-primary">Create Campaign</button>
            <button type="submit" name="save_as_draft" value="1" class="btn btn-outline-dp" formnovalidate>Save as Draft (Pay Later)</button>
            <a class="btn btn-outline-dp" href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a>
        </div>
    </form>
</section>
@endsection
