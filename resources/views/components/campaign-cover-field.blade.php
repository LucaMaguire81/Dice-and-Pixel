@props(['coverUrl' => null])

<x-form.field
    name="cover_image"
    type="file"
    label="Campaign cover (optional)"
    accept="image/jpeg,image/png,image/webp,image/gif"
    help="Choose a JPG, PNG, WebP or GIF up to 5 MB."
/>

@if ($coverUrl)
    <img src="{{ $coverUrl }}" class="dp-campaign-cover-preview mb-2" alt="Current campaign cover">
    <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="remove-cover" name="remove_cover" value="1"
            @checked(old('remove_cover'))>
        <label class="form-check-label" for="remove-cover">Remove the current cover</label>
    </div>
@endif
