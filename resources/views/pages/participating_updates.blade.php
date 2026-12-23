@extends('layouts.app')

@section('title', 'Updates from campaigns I support | ' . config('app.name'))

@section('content')
{{-- US38: updates posted on campaigns the authenticated user participates in --}}
<section id="participating-updates">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Updates from campaigns I support</h1>
            <p class="dp-lead mb-0">
                Every progress update from the campaigns you contributed to, newest first.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('users.contributions', $owner->id) }}">
                <i class="bi bi-wallet2 me-1"></i>My contributions
            </a>
            <a class="btn btn-outline-dp" href="{{ route('campaigns.index') }}">Public Catalogue</a>
        </div>
    </header>

    <p class="dp-meta">
        <span class="fw-semibold">{{ $totalUpdates }}</span>
        {{ $totalUpdates === 1 ? 'update' : 'updates' }}
        from <span class="fw-semibold">{{ $campaigns->count() }}</span>
        {{ $campaigns->count() === 1 ? 'campaign' : 'campaigns' }} you support.
    </p>

    @if ($campaigns->isNotEmpty())
        <form
            method="GET"
            action="{{ route('users.updates', $owner->id) }}"
            class="dp-search-form mb-4"
            role="search"
            data-ajax-filter-form
            data-ajax-filter-target="participating-updates-results"
        >
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-lg-4">
                    <label for="updates-campaign" class="form-label">Campaign</label>
                    <select id="updates-campaign" name="campaign" class="form-select">
                        <option value="">All campaigns I support</option>
                        @foreach ($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" @selected($selectedCampaignId === $campaign->id)>
                                {{ $campaign->title }} ({{ $campaign->updates_count }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Only campaigns you contributed to are listed.</div>
                </div>
                <div class="col-12 col-md-6 col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-dp-primary">Show updates</button>
                    <a
                        class="btn btn-outline-secondary {{ $selectedCampaignId !== null ? '' : 'd-none' }}"
                        href="{{ route('users.updates', $owner->id) }}"
                        data-ajax-filter-reset
                    >
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    @endif

    <div id="participating-updates-results" aria-live="polite">

    @if ($updates->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-newspaper fs-3 d-block mb-2"></i>
            @if ($selectedCampaignId !== null)
                <p class="mb-2">This campaign has not posted any updates yet.</p>
            @elseif ($campaigns->isEmpty())
                <p class="mb-2">You have not supported any campaigns yet.</p>
                <a class="btn btn-dp-primary btn-sm" href="{{ route('campaigns.index') }}">Find a campaign to support</a>
            @else
                <p class="mb-2">The campaigns you support have not posted any updates yet.</p>
            @endif
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach ($updates as $update)
                <article class="dp-update-card">
                    <header>
                        <h2 class="h5 mb-1">{{ $update->title }}</h2>
                        <p class="dp-meta mb-2">
                            @if ($update->campaign)
                                <a
                                    class="fw-semibold"
                                    href="{{ route('campaigns.show', $update->campaign_id) }}#campaign-updates"
                                >{{ $update->campaign->title }}</a>
                                <span class="dp-badge dp-badge-{{ $update->campaign->status }}">
                                    {{ ucfirst($update->campaign->status) }}
                                </span>
                                @if ($update->campaign->category)
                                    <span>· {{ $update->campaign->category->name }}</span>
                                @endif
                                ·
                            @else
                                <span class="text-secondary">Deleted campaign ·</span>
                            @endif
                            <time datetime="{{ $update->date?->toIso8601String() }}">
                                {{ $update->date?->format('Y-m-d H:i') }}
                            </time>
                        </p>
                    </header>
                    <p class="dp-update-content mb-0">{{ $update->content }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $updates->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
