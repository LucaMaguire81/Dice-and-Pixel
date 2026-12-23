@props(['contributions'])
{{-- US22: Recent valid contributions (respecting anonymous flag) --}}
<section id="campaign-contributions" class="dp-section">
    <h2 class="dp-section-title">
        Recent Contributions (<span id="campaign-contributions-count">{{ $contributions instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $contributions->total() : $contributions->count() }}</span>)
    </h2>

    <div id="campaign-contributions-container">
        @if ($contributions->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-people fs-3 d-block mb-2"></i>
                <p class="mb-0">No contributions yet. Be the first to support this project!</p>
            </div>
        @else
            <ul class="dp-contribution-list">
                @foreach ($contributions as $contribution)
                    <li>
                        <div>
                            <strong>
                                @if ($contribution->is_anonymous || ! $contribution->user)
                                    <i class="bi bi-incognito me-1 text-secondary" aria-hidden="true"></i>Anonymous backer
                                @else
                                    {{ $contribution->user->name }}
                                @endif
                            </strong>
                            <div class="dp-meta">{{ $contribution->date?->format('Y-m-d H:i') }}</div>
                        </div>
                        <span class="dp-contribution-value">{{ $contribution->amountLabel() ?: $contribution->typeLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($contributions instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            {{ $contributions->fragment('campaign-contribution-panel')->links() }}
        @endif
    </div>
</section>
