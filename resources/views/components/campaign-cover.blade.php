@props(['url'])

@if ($url)
    <img class="dp-campaign-cover" src="{{ $url }}" alt="" loading="lazy">
@else
    <div class="dp-campaign-cover dp-campaign-cover-placeholder" aria-hidden="true">
        <i class="bi bi-controller"></i>
    </div>
@endif
