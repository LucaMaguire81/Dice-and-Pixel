@extends('layouts.app')

@section('title', 'My contributions')

@section('content')
    {{-- US27 / R406 / UI21: contribution history of the authenticated owner --}}
    <section id="contributions">
        <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <h1 class="mb-1">My contributions</h1>
                <p class="dp-lead mb-0">
                    Every contribution you made to a Dice &amp; Pixel campaign, both monetary and
                    non-monetary, with its current validation status.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-dp-primary" href="{{ route('users.updates', $owner->id) }}">
                    <i class="bi bi-newspaper me-1"></i>Campaign updates
                </a>
                <a class="btn btn-outline-dp" href="{{ route('campaigns.index') }}">Public Catalogue</a>
            </div>
        </header>

        @if ($publicCount + $anonymousCount > 0)
            <nav id="contribution-visibility-filters" class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter contributions by visibility"
                data-ajax-filter-nav data-ajax-filter-target="my-contributions-results" data-ajax-filter-sync="contribution-visibility-filters">
                <a
                    class="btn btn-sm {{ $selectedVisibility === null ? 'btn-dp-primary' : 'btn-outline-dp' }}"
                    @if ($selectedVisibility === null) aria-current="true" @endif
                    data-ajax-filter-link
                    href="{{ route('users.contributions', $owner->id) }}"
                >All ({{ $publicCount + $anonymousCount }})</a>
                <a
                    class="btn btn-sm {{ $selectedVisibility === 'public' ? 'btn-dp-primary' : 'btn-outline-dp' }}"
                    @if ($selectedVisibility === 'public') aria-current="true" @endif
                    data-ajax-filter-link
                    href="{{ route('users.contributions', ['user' => $owner->id, 'visibility' => 'public']) }}"
                >Public ({{ $publicCount }})</a>
                <a
                    class="btn btn-sm {{ $selectedVisibility === 'anonymous' ? 'btn-dp-primary' : 'btn-outline-dp' }}"
                    @if ($selectedVisibility === 'anonymous') aria-current="true" @endif
                    data-ajax-filter-link
                    href="{{ route('users.contributions', ['user' => $owner->id, 'visibility' => 'anonymous']) }}"
                ><i class="bi bi-incognito me-1" aria-hidden="true"></i>Anonymous ({{ $anonymousCount }})</a>
            </nav>
        @endif

        <div id="my-contributions-results" aria-live="polite">
        @if ($contributions->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-wallet2 fs-3 d-block mb-2"></i>
                @if ($selectedVisibility !== null)
                    <p class="mb-2">No {{ $selectedVisibility }} contributions found.</p>
                    <a class="btn btn-dp-primary btn-sm" href="{{ route('users.contributions', $owner->id) }}" data-ajax-filter-link>Show all contributions</a>
                @else
                    <p class="mb-2">You have not contributed to any campaign yet.</p>
                    <a class="btn btn-dp-primary btn-sm" href="{{ route('campaigns.index') }}">Browse the campaigns</a>
                @endif
            </div>
        @else
            <div class="dp-table-wrap">
                <div class="table-responsive">
                    <table role="table" class="table dp-mobile-table table-hover align-middle">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th role="columnheader" scope="col">Campaign</th>
                                <th role="columnheader" scope="col">Type</th>
                                <th role="columnheader" scope="col">Amount</th>
                                <th role="columnheader" scope="col">Date</th>
                                <th role="columnheader" scope="col">Status</th>
                                <th role="columnheader" scope="col">Visibility</th>
                                <th role="columnheader" scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($contributions as $contribution)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Campaign</span>
                                        <div class="dp-mobile-cell-value">
                                            @if ($contribution->campaign)
                                                <a href="{{ route('campaigns.show', $contribution->campaign_id) }}">
                                                    {{ $contribution->campaign->title }}
                                                </a>
                                            @else
                                                <span class="text-secondary">Deleted campaign</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Type</span>
                                        <div class="dp-mobile-cell-value">{{ $contribution->typeLabel() }}</div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Amount</span>
                                        <div class="dp-mobile-cell-value">{{ $contribution->amountLabel() ?? 'N/A' }}</div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Date</span>
                                        <div class="dp-mobile-cell-value">
                                            <time datetime="{{ $contribution->date?->toIso8601String() }}">
                                                {{ $contribution->date?->format('Y-m-d H:i') }}
                                            </time>
                                        </div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Status</span>
                                        <div class="dp-mobile-cell-value">
                                            @if ($contribution->is_valid)
                                                <span class="status status-valid">Valid</span>
                                            @else
                                                <span class="status status-invalid">Invalidated</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Visibility</span>
                                        <div class="dp-mobile-cell-value">
                                            @if ($contribution->is_anonymous)
                                                <span class="text-secondary"><i class="bi bi-incognito me-1" aria-hidden="true"></i>Anonymous</span>
                                            @else
                                                <span><i class="bi bi-globe2 me-1 text-secondary" aria-hidden="true"></i>Public</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td role="cell">
                                        <span class="dp-mobile-cell-label" aria-hidden="true">Action</span>
                                        <div class="dp-mobile-cell-value">
                                            @if ($contribution->is_valid)
                                                <form method="POST" action="{{ route('contributions.visibility', $contribution->id) }}">
                                                    <x-csrf />
                                                    <input type="hidden" name="visibility" value="{{ $contribution->is_anonymous ? 'public' : 'anonymous' }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-dp">
                                                        {{ $contribution->is_anonymous ? 'Make public' : 'Make anonymous' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-secondary">N/A</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">
                {{ $contributions->links() }}
            </div>
        @endif
        </div>
    </section>
@endsection
