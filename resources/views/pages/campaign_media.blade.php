@extends('layouts.app')

@section('title', 'Manage Media: ' . $campaign->title . ' | ' . config('app.name'))

@section('content')
{{-- US35: Manage Campaign Media (images, video, and files) --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
        <li class="breadcrumb-item"><a href="{{ route('campaigns.show', $campaign->id) }}">{{ $campaign->title }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Manage Media</li>
    </ol>
</nav>

<section id="manage-campaign-media">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Manage Campaign Media</h1>
            <p class="dp-lead mb-0">
                Showcase screenshots, trailers, and downloadable press kits or rulebooks for
                <strong>{{ $campaign->title }}</strong>
                <span class="text-secondary">({{ $mediaItems->count() }} / {{ $maxItems }})</span>.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>View Campaign
            </a>
            <a class="btn btn-outline-dp" href="{{ route('campaigns.edit', $campaign->id) }}">
                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit Campaign
            </a>
        </div>
    </header>

    <x-form.summary title="Media item could not be added. Check the highlighted fields." />

    @if ($mediaItems->count() >= $maxItems)
        <div class="alert alert-warning" role="note">
            You have reached the maximum of {{ $maxItems }} media items for this campaign. Remove an existing item before adding another.
        </div>
    @endif

    <section class="dp-section" aria-labelledby="add-media-title">
        <h2 id="add-media-title" class="dp-section-title">Add Media Item</h2>

        <form
            method="POST"
            action="{{ route('campaigns.media.store', $campaign->id) }}"
            enctype="multipart/form-data"
            class="dp-form-card"
            data-guided-form
            novalidate
        >
            <x-csrf />

            <x-form.field
                as="select"
                name="media_type"
                id="media-type"
                label="Media type"
                help="Choose whether you are adding an image, a video, or a downloadable file."
                required
            >
                <option value="image" @selected(old('media_type', 'image') === 'image')>Image</option>
                <option value="video" @selected(old('media_type') === 'video')>Video</option>
                <option value="file" @selected(old('media_type') === 'file')>File</option>
            </x-form.field>

            <div class="mb-3">
                <label for="media-file" class="form-label">Upload a file</label>
                <input
                    id="media-file"
                    name="media_file"
                    type="file"
                    class="form-control @error('media_file') is-invalid @enderror"
                    aria-describedby="media-file-help @error('media_file') media-file-error @enderror"
                    @if ($errors->has('media_file')) aria-invalid="true" @endif
                >
                <div id="media-file-help" class="form-text">
                    Images: JPG, PNG, WebP, GIF (max 5 MB).
                    Videos: MP4, WebM, OGG, MOV (max 20 MB).
                    Files: PDF, ZIP, TXT, MD, DOC, DOCX (max 10 MB).
                </div>
                @error('media_file')
                    <div id="media-file-error" class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <x-form.field
                name="media_url"
                id="media-url"
                type="url"
                label="Or external media URL"
                placeholder="https://..."
                help="Images: direct link (.jpg, .png, .webp, .gif, .svg, .avif). Videos: YouTube/Vimeo or .mp4/.webm/.ogg/.mov. Files: direct .pdf/.zip/.txt/.md/.doc/.docx link. Leave blank if uploading a file."
                maxlength="{{ \App\Models\Media::MAX_URL_LENGTH }}"
            />

            <div class="dp-form-actions">
                <button
                    type="submit"
                    class="btn btn-dp-primary"
                    @disabled($mediaItems->count() >= $maxItems)
                >
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Add Media
                </button>
                <a class="btn btn-outline-dp" href="{{ route('campaigns.show', $campaign->id) }}">Cancel</a>
            </div>
        </form>
    </section>

    <section class="dp-section" aria-labelledby="current-media-title">
        <h2 id="current-media-title" class="dp-section-title">
            Current Campaign Media ({{ $mediaItems->count() }})
        </h2>

        @if ($mediaItems->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-images fs-3 d-block mb-2" aria-hidden="true"></i>
                <p class="mb-0">No media items attached to this campaign yet. Add images, videos, or files above.</p>
            </div>
        @else
            <div class="dp-media-grid">
                @foreach ($mediaItems as $item)
                    <x-media-card :item="$item" :campaign="$campaign" :can-delete="true" />
                @endforeach
            </div>
        @endif
    </section>
</section>
@endsection
