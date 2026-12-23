{{--
    US06: Guided form field.

    Renders a label, the requested control, optional contextual help and an inline
    contextual error message. The error is linked to the control through
    aria-describedby / aria-invalid so screen readers announce it as well.

    Props:
      name         field name (also used to resolve old() and validation errors)
      label        visible label (defaults to a humanised field name)
      type         input type (input only)
      as           input | textarea | select
      id           control id (defaults to a slug of the name)
      value        explicit value (defaults to old(name))
      help         contextual help shown under the control
      placeholder  placeholder text; defaults to the help text when none is given
      required     marks the field as required
      describedBy  extra ids to append to aria-describedby (e.g. char counters)
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'as' => 'input',
    'id' => null,
    'value' => null,
    'help' => null,
    'placeholder' => null,
    'required' => false,
    'describedBy' => null,
])

@php
    $fieldId = $id ?? 'field-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $name);
    $errorId = $fieldId.'-error';
    $helpId = $fieldId.'-help';
    $hasError = $errors->has($name);
    $current = $value ?? old($name);
    $labelText = $label ?? \Illuminate\Support\Str::headline($name);
    $placeholderText = $placeholder ?? $help;

    $describedByParts = collect([
        $help ? $helpId : null,
        $hasError ? $errorId : null,
        $describedBy,
    ])->filter()->implode(' ');

    $controlClasses = ['form-control', 'is-invalid' => $hasError];
    $selectClasses = ['form-select', 'is-invalid' => $hasError];
@endphp

<div class="mb-3">
    <label for="{{ $fieldId }}" class="form-label">
        {{ $labelText }}@if ($required)<span class="text-danger ms-1" aria-hidden="true">*</span><span class="visually-hidden">(required)</span>@endif
    </label>

    @if ($as === 'textarea')
        <textarea
            id="{{ $fieldId }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @if ($placeholderText) placeholder="{{ $placeholderText }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedByParts !== '') aria-describedby="{{ $describedByParts }}" @endif
            {{ $attributes->class($controlClasses) }}
        >{{ $current }}</textarea>
    @elseif ($as === 'select')
        <select
            id="{{ $fieldId }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedByParts !== '') aria-describedby="{{ $describedByParts }}" @endif
            {{ $attributes->class($selectClasses) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type !== 'file') value="{{ $current }}" @endif
            @if ($required) required @endif
            @if ($placeholderText) placeholder="{{ $placeholderText }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedByParts !== '') aria-describedby="{{ $describedByParts }}" @endif
            {{ $attributes->class($controlClasses) }}
        >
    @endif

    @if ($help)
        <div id="{{ $helpId }}" class="form-text">{{ $help }}</div>
    @endif

    @if ($hasError)
        <div id="{{ $errorId }}" class="invalid-feedback d-block" role="alert">
            {{ $errors->first($name) }}
        </div>
    @endif
</div>
