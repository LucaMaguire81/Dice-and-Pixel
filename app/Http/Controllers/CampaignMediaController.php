<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Media;
use App\Support\FormGuidance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class CampaignMediaController extends Controller
{
    /**
     * US35: Show the campaign media management page to the active campaign creator.
     */
    public function index(Campaign $campaign): View|RedirectResponse
    {
        Gate::authorize('manage', [Media::class, $campaign]);

        if (in_array($campaign->status, ['archived', 'suspended'], true)) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Media cannot be modified on an archived or suspended campaign.']);
        }

        $campaign->load(['category', 'media']);

        return view('pages.campaign_media', [
            'campaign' => $campaign,
            'mediaItems' => $campaign->media,
            'maxItems' => Media::MAX_ITEMS_PER_CAMPAIGN,
        ]);
    }

    /**
     * US35: Validate and attach a new uploaded file or external URL to a campaign.
     */
    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('manage', [Media::class, $campaign]);

        if (in_array($campaign->status, ['archived', 'suspended'], true)) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Media cannot be modified on an archived or suspended campaign.']);
        }

        if ($campaign->media()->count() >= Media::MAX_ITEMS_PER_CAMPAIGN) {
            return redirect()
                ->route('campaigns.media.index', $campaign->id)
                ->withErrors(['media_file' => 'A campaign can have at most '.Media::MAX_ITEMS_PER_CAMPAIGN.' media items.'])
                ->withInput();
        }

        $input = $request->all();
        // Cast only scalars: an array input (media_url[]=x) must fail validation
        // instead of raising "Array to string conversion" and returning a 500.
        $rawUrl = $input['media_url'] ?? '';
        $normalizedUrl = is_string($rawUrl) ? trim($rawUrl) : '';
        $input['media_url'] = $normalizedUrl !== '' ? $normalizedUrl : null;

        $rawMediaType = $input['media_type'] ?? '';
        $mediaType = is_string($rawMediaType) ? $rawMediaType : '';
        $fileRules = match ($mediaType) {
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.Media::MAX_IMAGE_KB],
            'video' => ['nullable', 'file', 'mimes:mp4,webm,ogg,mov', 'max:'.Media::MAX_VIDEO_KB],
            'file' => ['nullable', 'file', 'mimes:pdf,zip,txt,md,doc,docx', 'max:'.Media::MAX_FILE_KB],
            default => ['nullable', 'file'],
        };

        $messages = array_merge(FormGuidance::messages(), [
            'media_file.mimes' => 'The :attribute must be one of the allowed formats for the selected media type (:values).',
        ]);

        $validator = Validator::make($input, [
            'media_type' => ['required', 'string', 'in:'.implode(',', Media::TYPES)],
            'media_file' => $fileRules,
            'media_url' => ['nullable', 'string', 'max:'.Media::MAX_URL_LENGTH, 'url:http,https'],
        ], $messages, FormGuidance::attributes());

        $validator->after(function ($validator) use ($request, $normalizedUrl, $mediaType): void {
            $hasFile = $request->hasFile('media_file');
            $hasUrl = $normalizedUrl !== '';

            if (! $hasFile && ! $hasUrl) {
                $validator->errors()->add('media_file', 'Upload a file or provide an external media URL.');
            }

            if ($hasFile && $hasUrl) {
                $validator->errors()->add('media_url', 'Provide either an uploaded file or an external URL, not both.');
            }

            if (! $hasFile && $hasUrl && in_array($mediaType, Media::TYPES, true) && ! $validator->errors()->has('media_url')) {
                $urlTypeError = Media::externalUrlErrorForType($normalizedUrl, $mediaType);
                if ($urlTypeError !== null) {
                    $validator->errors()->add('media_url', $urlTypeError);
                }
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->route('campaigns.media.index', $campaign->id)
                ->withErrors($validator)
                ->withInput();
        }

        $storedUrl = $normalizedUrl;
        $storedPath = null;

        if ($request->hasFile('media_file')) {
            $file = $request->file('media_file');
            $storedPath = $file->storeAs('campaigns/'.$campaign->id, $this->storedFileName($file), 'public');
            $storedUrl = $storedPath;
        }

        try {
            Media::create([
                'url' => $storedUrl,
                'type' => $mediaType,
                'campaign_id' => $campaign->id,
                'user_id' => Auth::id(),
                'administrator_id' => null,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            // Never leave an uploaded file behind when the row cannot be written.
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            return redirect()
                ->route('campaigns.media.index', $campaign->id)
                ->withErrors(['media_file' => 'The media item could not be saved. Please try again.'])
                ->withInput();
        }

        return redirect()
            ->route('campaigns.media.index', $campaign->id)
            ->withSuccess('Media item added to your campaign.');
    }

    /**
     * US35: Build a readable, sanitised and unique filename for a stored upload,
     * so the gallery shows something recognisable instead of a random hash.
     */
    private function storedFileName(UploadedFile $file): string
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $base = $base !== '' ? Str::limit($base, 60, '') : 'media';
        $extension = strtolower($file->getClientOriginalExtension());
        $extension = $extension !== '' ? '.'.$extension : '';

        return $base.'-'.Str::lower(Str::random(6)).$extension;
    }

    /**
     * US35: Remove a media item from a campaign and clean up any stored local file.
     */
    public function destroy(Campaign $campaign, Media $media): RedirectResponse
    {
        if ($media->campaign_id !== $campaign->id) {
            abort(404);
        }

        Gate::authorize('delete', [$media, $campaign]);

        if (in_array($campaign->status, ['archived', 'suspended'], true)) {
            return redirect()
                ->route('campaigns.show', $campaign->id)
                ->withErrors(['status' => 'Media cannot be modified on an archived or suspended campaign.']);
        }

        $localPath = $media->localStoragePath();
        $media->delete();

        if ($localPath !== null && Storage::disk('public')->exists($localPath)) {
            Storage::disk('public')->delete($localPath);
        }

        return redirect()
            ->route('campaigns.media.index', $campaign->id)
            ->withSuccess('Media item removed from your campaign.');
    }
}
