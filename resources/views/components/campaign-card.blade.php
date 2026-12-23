{{--
    Campaign card (US11, US18, US19).

    Two presentations share the same card shell:

    - variant="compact" (default) is the home dashboard card with the funding
      progress bar and the remaining days.
    - variant="catalogue" is the discovery card with the update count and the
      deadline date.

    The funding figures come from the Campaign model (fundedAmount,
    fundingPercentage, daysLeft), so the template holds no @php block.
--}}
@props(['campaign', 'variant' => 'compact'])

@php($funded = $campaign->fundedAmount())

@if ($variant === 'catalogue')
    <div class="col">
        <article class="card dp-card dp-campaign-card h-100">
            <x-campaign-cover :url="$campaign->coverUrl()" />
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h2 class="card-title mb-0">
                        <a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a>
                    </h2>
                    <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                </div>

                <p class="dp-meta mb-0">
                    @if ($campaign->category)
                        <i class="bi bi-tag me-1"></i>{{ $campaign->category->name }}
                    @endif
                    @if ($campaign->creator)
                        <span class="mx-1">&middot;</span><i class="bi bi-person me-1"></i>{{ $campaign->creator->name }}
                    @endif
                    <span class="mx-1">&middot;</span><i class="bi bi-newspaper me-1"></i>{{ $campaign->updates_count }} updates
                </p>

                <div class="dp-funding">
                    <span><strong>{{ number_format($funded, 2) }} EUR</strong> raised</span>
                    <span class="dp-meta">of {{ number_format((float) $campaign->goal, 2) }} EUR</span>
                </div>

                <p class="dp-meta mb-0">
                    <strong>Deadline:</strong> {{ $campaign->deadlineLabel() }}
                </p>

                <a class="btn btn-outline-dp btn-sm mt-2 align-self-start" href="{{ route('campaigns.show', $campaign->id) }}">
                    View campaign <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </article>
    </div>
@else
    <div class="col">
        <article class="card dp-card dp-campaign-card h-100">
            <x-campaign-cover :url="$campaign->coverUrl()" />
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h3 class="card-title mb-0">
                        <a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a>
                    </h3>
                    <span class="dp-badge dp-badge-{{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span>
                </div>

                <p class="dp-meta mb-0">
                    {{ $campaign->category?->name ?? 'Uncategorised' }}
                    &middot; by {{ $campaign->creator?->name ?? 'Unknown' }}
                </p>

                @isset($campaign->backers_count)
                    <p class="dp-meta mb-0">
                        <i class="bi bi-people me-1"></i>
                        {{ number_format((int) $campaign->backers_count) }}
                        {{ (int) $campaign->backers_count === 1 ? 'backer' : 'backers' }}
                    </p>
                @endisset

                <div class="dp-funding">
                    <span><strong>{{ number_format($funded, 2) }} EUR</strong> raised</span>
                    <span class="dp-meta">of {{ number_format((float) $campaign->goal, 2) }} EUR</span>
                </div>

                @php($percent = $campaign->fundingPercentage($funded))
                @php($bar = $campaign->fundingPercentageCapped($funded))

                <div class="progress dp-progress" role="progressbar" aria-label="Funding progress" aria-valuenow="{{ $bar }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $bar }}%"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <span class="dp-progress-label">{{ $percent }}% funded</span>
                    <span class="dp-progress-label">
                        <i class="bi bi-clock me-1"></i>
                        {{ $campaign->daysLeft() }} {{ $campaign->daysLeft() === 1 ? 'day' : 'days' }} left
                    </span>
                </div>

                <a class="btn btn-outline-dp btn-sm mt-2 align-self-start" href="{{ route('campaigns.show', $campaign->id) }}">
                    View campaign <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </article>
    </div>
@endif
