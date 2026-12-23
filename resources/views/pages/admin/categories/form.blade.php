@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="dp-form-card">
    <x-csrf />
    @if (! empty($method))
        @method($method)
    @endif

    <div class="mb-3">
        <label for="name" class="form-label">Name</label>
        <input
            id="name"
            name="name"
            type="text"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $category->name ?? '') }}"
            maxlength="{{ \App\Http\Controllers\AdminCategoryController::MAX_NAME_LENGTH }}"
            required
            autofocus
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description <span class="text-secondary">(optional)</span></label>
        <textarea
            id="description"
            name="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            maxlength="{{ \App\Http\Controllers\AdminCategoryController::MAX_DESCRIPTION_LENGTH }}"
        >{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="dp-form-actions">
        <button type="submit" class="btn btn-dp-primary">{{ $submitLabel }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Cancel</a>
    </div>
</form>
