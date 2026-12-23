@extends('layouts.app')

@section('title', 'Opening Fee: ' . $campaign->title . ' | ' . config('app.name'))

@section('content')
{{-- US50: Campaign opening fee calculation and payment confirmation --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Opening Fee</li>
    </ol>
</nav>

<section id="campaign-opening-fee">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="mb-0">Campaign Opening Fee</h1>
                <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
            </div>
            <p class="dp-lead mb-0">
                Confirm the opening fee for <strong>{{ $campaign->title }}</strong> to publish it on {{ config('app.name') }}.
            </p>
        </div>
        <a class="btn btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">Back to Campaign</a>
    </header>

    <div class="dp-stat-grid mb-4">
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format($feeAmount, 2) }} EUR</span>
            <span class="dp-stat-label">Opening fee (5% of goal, 5.00-250.00 EUR)</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ number_format((float) $campaign->goal, 2) }} EUR</span>
            <span class="dp-stat-label">Funding goal</span>
        </div>
        <div class="dp-stat">
            <span class="dp-stat-value">{{ $campaign->is_opening_fee_paid ? 'Paid' : 'Pending' }}</span>
            <span class="dp-stat-label">Fee status</span>
        </div>
    </div>

    @if ($campaign->is_opening_fee_paid)
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            The opening fee of <strong>{{ number_format($feeAmount, 2) }} EUR</strong> has already been paid.
        </div>
    @elseif (! $campaign->deadline?->isFuture())
        <div class="alert alert-warning" role="status">Choose a new deadline before activating this campaign.</div>
        <a class="btn btn-dp-primary" href="{{ route('campaigns.edit', $campaign->id) }}">Edit campaign deadline</a>
    @else
        <x-form.summary title="Opening fee payment could not be completed. Check the field below." />

        <form method="POST" action="{{ route('campaigns.openingFee.pay', $campaign->id) }}" class="dp-form-card" data-guided-form novalidate>
            <x-csrf />

            <p class="mb-3">
                Dice &amp; Pixel charges a one-time opening fee equal to <strong>5%</strong> of your campaign goal
                (minimum {{ number_format(\App\Models\Campaign::OPENING_FEE_MIN, 2) }} EUR,
                maximum {{ number_format(\App\Models\Campaign::OPENING_FEE_MAX, 2) }} EUR).
                Once paid, your campaign becomes <strong>Active</strong> and visible to backers.
            </p>

            <div class="form-check mb-4">
                <input
                    type="checkbox"
                    name="confirm_opening_fee"
                    value="1"
                    class="form-check-input @error('confirm_opening_fee') is-invalid @enderror"
                    id="confirm_opening_fee"
                    @checked(old('confirm_opening_fee'))
                    aria-describedby="confirm_opening_fee-help{{ $errors->has('confirm_opening_fee') ? ' confirm_opening_fee-error' : '' }}"
                    @error('confirm_opening_fee') aria-invalid="true" @enderror
                    required
                >
                <label class="form-check-label" for="confirm_opening_fee">
                    I confirm the opening fee payment of <strong>{{ number_format($feeAmount, 2) }} EUR</strong>
                </label>
                <div id="confirm_opening_fee-help" class="form-text">
                    Your campaign will be published immediately after confirmation.
                </div>
                @error('confirm_opening_fee')
                    <div id="confirm_opening_fee-error" class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="dp-form-actions">
                <button type="submit" class="btn btn-dp-primary">
                    <i class="bi bi-credit-card me-1" aria-hidden="true"></i>Pay Opening Fee &amp; Publish Campaign
                </button>
                <a class="btn btn-outline-dp" href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a>
            </div>
        </form>
    @endif
</section>
@endsection
