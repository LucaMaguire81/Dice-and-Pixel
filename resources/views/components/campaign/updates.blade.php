{{--
    US34: the campaign progress updates list, newest first.
--}}
@props(['campaign', 'updates' => null, 'panelId' => 'campaign-updates'])
@php($updates = $updates ?? $campaign->updates)

{{-- US34: Campaign updates list ordered chronologically (newest first) --}}
<section @if($panelId) id="{{ $panelId }}" @endif class="dp-section">
    <h2 class="dp-section-title">Campaign Updates ({{ $updates instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $updates->total() : $updates->count() }})</h2>

    @if ($updates->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-newspaper fs-3 d-block mb-2"></i>
            <p class="mb-0">No updates have been posted yet.</p>
        </div>
    @else
        @foreach ($updates as $update)
            <article class="dp-update-card">
                <header>
                    <h3 class="h5 mb-1">{{ $update->title }}</h3>
                    <p class="dp-meta mb-2"><small>Posted on {{ $update->date?->format('Y-m-d H:i') }}</small></p>
                </header>
                <p class="dp-update-content mb-0">{{ $update->content }}</p>
            </article>
        @endforeach
    @endif
    @if ($updates instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        {{ $updates->fragment('campaign-updates')->links() }}
    @endif
</section>

{{-- US34 (R306): Post Update Form restricted to the campaign creator (OWN) --}}
@can('postUpdate', $campaign)
    @if (! in_array($campaign->status, ['archived', 'suspended'], true))
        <section id="post-update" class="dp-section">
            <h2 class="dp-section-title">Post Campaign Update</h2>

            <form method="POST" action="{{ route('campaigns.updates.store', $campaign->id) }}" class="dp-form-card" data-guided-form novalidate>
                <x-csrf />

                <x-form.field
                    name="title"
                    id="update-title"
                    label="Update title"
                    placeholder="e.g. Milestone reached: new characters revealed"
                    help="A short headline for this update (max {{ \App\Models\CampaignUpdate::MAX_TITLE_LENGTH }} characters)."
                    maxlength="{{ \App\Models\CampaignUpdate::MAX_TITLE_LENGTH }}"
                    required
                />

                <x-form.field
                    name="content"
                    as="textarea"
                    id="update-content"
                    label="Content"
                    placeholder="What progress did you make? Share milestones, screenshots or next steps."
                    help="Maximum {{ \App\Models\CampaignUpdate::MAX_CONTENT_LENGTH }} characters. Followers will be notified."
                    rows="4"
                    maxlength="{{ \App\Models\CampaignUpdate::MAX_CONTENT_LENGTH }}"
                    data-char-counter="update-char-count"
                    described-by="update-char-count"
                    required
                />
                <div class="d-flex justify-content-end mt-1">
                    <span id="update-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('content', '')) }} / {{ \App\Models\CampaignUpdate::MAX_CONTENT_LENGTH }}</span>
                </div>

                <button type="submit" class="btn btn-dp-primary">Publish Update</button>
            </form>
        </section>
    @endif
@endcan
