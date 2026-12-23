{{--
    US35: one media item (image, embedded video, direct video or file) with
    its open/download action and the optional remove control.

    The Media model resolves the URLs, so the component keeps no @php block.
--}}
@props(['item', 'campaign', 'canDelete' => false])

<article class="dp-media-card">
    @if ($item->type === 'image')
        <div class="dp-media-preview">
            <a href="{{ $item->resolvedUrl() }}" target="_blank" rel="noopener noreferrer">
                <img src="{{ $item->resolvedUrl() }}" alt="{{ $campaign->title }}: {{ $item->displayName() }}" loading="lazy">
            </a>
        </div>
    @elseif ($item->type === 'video')
        @if ($item->embedUrl() !== null)
            <div class="dp-media-preview">
                <iframe
                    src="{{ $item->embedUrl() }}"
                    title="{{ $campaign->title }} video"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen
                    loading="lazy"
                ></iframe>
            </div>
        @elseif ($item->isDirectVideo())
            <div class="dp-media-preview">
                <video controls preload="metadata" src="{{ $item->resolvedUrl() }}">
                    Your browser does not support embedded videos.
                </video>
            </div>
        @else
            <div class="dp-media-file-box">
                <i class="bi bi-play-circle fs-1 text-primary mb-2" aria-hidden="true"></i>
                <a href="{{ $item->resolvedUrl() }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-break">
                    {{ $item->displayName() }}
                </a>
            </div>
        @endif
    @else
        <div class="dp-media-file-box">
            <i class="bi bi-file-earmark-arrow-down fs-1 text-primary mb-2" aria-hidden="true"></i>
            <a href="{{ $item->resolvedUrl() }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-break">
                {{ $item->displayName() }}
            </a>
        </div>
    @endif

    <div class="dp-media-footer">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="dp-badge">{{ $item->typeLabel() }}</span>
            <a class="btn btn-sm btn-outline-dp" href="{{ $item->resolvedUrl() }}" target="_blank" rel="noopener noreferrer">
                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>{{ $item->type === 'file' ? 'Download / Open' : 'Open' }}
            </a>
        </div>

        @if (! empty($canDelete))
            <form
                method="POST"
                action="{{ route('campaigns.media.destroy', [$campaign->id, $item->id]) }}"
                data-confirm-title="Remove media item?"
                data-confirm-message="This media item will be removed from {{ $campaign->title }}."
                data-confirm-button="Remove Media"
            >
                <x-csrf />
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove
                </button>
            </form>
        @endif
    </div>
</article>
