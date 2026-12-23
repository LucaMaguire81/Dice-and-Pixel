{{--
    US06: Form-level validation summary.

    Lists every validation error above the form so the user sees the whole
    picture before scrolling through the fields.
--}}
@props(['title' => 'Please review the highlighted fields and try again.'])

@if ($errors->any())
    <div {{ $attributes->class(['alert alert-danger dp-form-summary']) }} role="alert" tabindex="-1">
        <p class="fw-semibold mb-2">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ $title }}
        </p>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
