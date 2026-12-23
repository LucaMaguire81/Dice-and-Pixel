@extends('layouts.app')

@section('title', 'My Campaigns | ' . config('app.name'))

@section('content')
<section id="user-campaigns">
    <header class="dp-page-header">
        <h1>My Campaigns</h1>
    </header>
    <x-creator-navigation />
    @error('status')
        <div class="alert alert-warning" role="alert">{{ $message }}</div>
    @enderror

    @if ($campaigns->isEmpty())
        <div class="dp-empty">
            <p class="mb-0">You have not created any campaigns yet.</p>
        </div>
    @else
        <div class="d-grid gap-3">
            @foreach ($campaigns as $campaign)
                <article class="card dp-card p-3">
                    <div class="row align-items-center g-3">
                        <div class="col-md-5">
                            <h2 class="h5 mb-1"><a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a></h2>
                            <span class="dp-meta">{{ $campaign->category?->name ?? 'Uncategorised' }}</span>
                            @if ($campaign->user_id !== $owner->id)
                                <span class="badge text-bg-info">Collaborator</span>
                            @endif
                            @if ($campaign->status === 'suspended')
                                <span class="dp-badge dp-badge-suspended">Suspended</span>
                            @elseif (! $campaign->is_opening_fee_paid)
                                @can('payOpeningFee', $campaign)
                                    <a class="badge text-bg-warning" href="{{ route('campaigns.openingFee.show', $campaign->id) }}">Draft · Fee pending · Review fee</a>
                                @else
                                    <span class="badge text-bg-warning">Draft · Fee pending</span>
                                @endcan
                            @else
                                <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                            @endif
                        </div>
                        <div class="col-md">
                            @if ($campaign->user_id === $owner->id)
                                <a href="{{ route('users.campaigns.contributions', ['user' => $owner->id, 'campaign' => $campaign->id]) }}">{{ number_format($campaign->fundedAmount(), 2) }} EUR</a>
                            @else
                                <span>{{ number_format($campaign->fundedAmount(), 2) }} EUR</span>
                            @endif
                            <span class="dp-meta">of {{ number_format((float) $campaign->goal, 2) }} EUR</span>
                            <div class="dp-meta">
                                @if ($campaign->user_id === $owner->id)
                                    <a href="{{ route('users.comments', ['user' => $owner->id, 'campaign' => $campaign->id]) }}">{{ $campaign->comments_count }} comments</a>
                                @else
                                    <a href="{{ route('campaigns.show', $campaign->id) }}#campaign-comments">{{ $campaign->comments_count }} comments</a>
                                @endif
                                &middot; {{ $campaign->updates_count }} updates
                            </div>
                        </div>
                        <div class="col-md-auto d-flex flex-wrap gap-2">
                            @can('update', $campaign)
                                @if ($campaign->status !== 'suspended')
                                    <a class="btn btn-sm btn-dp-primary" href="{{ route('campaigns.edit', $campaign->id) }}">Edit</a>
                                @endif
                            @endcan
                            @can('delete', $campaign)
                                @if (!in_array($campaign->status, ['archived', 'suspended'], true))
                                    <form method="POST" action="{{ route('campaigns.archive', $campaign->id) }}"
                                          data-confirm-title="Archive campaign?"
                                          data-confirm-message="This campaign will be hidden from the public. Its data and contributions will be preserved. Only an administrator can make it public again."
                                          data-confirm-button="Archive campaign">
                                        @method('PUT')
                                        <x-csrf />
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Archive</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
