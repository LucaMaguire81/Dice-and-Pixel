@extends('layouts.app')

@section('title', 'Followed campaigns')

@section('content')
    {{-- US28 / R407 / UI22: campaigns followed by the authenticated owner --}}
    <section id="following">
        <header class="dp-page-header">
            <h1>Followed campaigns</h1>
            <p class="dp-lead">
                Campaigns you follow send you a notification whenever their creator publishes
                an update or the campaign changes status.
            </p>
        </header>

        <form method="POST" action="{{ route('users.following.digest', $owner->id) }}" class="dp-form-card mb-4">
            @method('PUT')
            <x-csrf />
            <input type="hidden" name="monthly_digest_enabled" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="monthly_digest_enabled" value="1" id="monthly-digest" @checked($owner->monthly_digest_enabled)>
                <label class="form-check-label" for="monthly-digest">Receive a monthly email summary of followed campaigns</label>
            </div>
            <button type="submit" class="btn btn-sm btn-dp-primary mt-2">Save preference</button>
        </form>

        @if ($follows->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-bookmark-heart fs-3 d-block mb-2"></i>
                <p class="mb-2">You are not following any campaign yet.</p>
                <a class="btn btn-dp-primary btn-sm" href="{{ route('campaigns.index') }}">Browse the campaigns</a>
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                @foreach ($follows as $follow)
                    @php
                        $campaign = $follow->campaign;
                        $goal = $campaign ? (float) $campaign->goal : 0;
                        $raised = $campaign ? (float) ($campaign->raised ?? 0) : 0;
                        $percent = $goal > 0 ? min(100, round($raised / $goal * 100, 1)) : 0;
                    @endphp

                    @if ($campaign)
                        <div class="col">
                            <article class="card dp-card dp-campaign-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <h2 class="card-title mb-0">
                                            <a href="{{ route('campaigns.show', $campaign->id) }}">
                                                {{ $campaign->title }}
                                            </a>
                                        </h2>
                                        <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                                    </div>

                                    <p class="dp-meta mb-0">
                                        {{ $campaign->category?->name ?? 'Uncategorised' }}
                                        &middot; Followed on {{ $follow->followed_at?->format('Y-m-d') }}
                                    </p>

                                    <p>{{ \Illuminate\Support\Str::limit($campaign->description, 140) }}</p>

                                    <div class="progress dp-progress" role="progressbar" aria-label="Funding progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <p class="dp-meta mb-0">
                                        {{ number_format($raised, 2) }} / {{ number_format($goal, 2) }} EUR
                                        ({{ $percent }}%)
                                    </p>
                                </div>
                            </article>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="mt-4">
                {{ $follows->links() }}
            </div>
        @endif
    </section>
@endsection
