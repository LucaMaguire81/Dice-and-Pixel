<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    public const TYPES = ['image', 'video', 'file'];

    public const MAX_ITEMS_PER_CAMPAIGN = 20;

    public const MAX_URL_LENGTH = 500;

    public const MAX_IMAGE_KB = 5120;

    public const MAX_VIDEO_KB = 20480;

    public const MAX_FILE_KB = 10240;

    protected $table = 'media';

    public $timestamps = false;

    protected $fillable = [
        'url',
        'type',
        'campaign_id',
        'user_id',
        'administrator_id',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administrator_id');
    }

    /**
     * Resolve the public URL for rendering or downloading this media item.
     */
    public function resolvedUrl(): string
    {
        if (str_starts_with($this->url, 'http://') || str_starts_with($this->url, 'https://')) {
            return $this->url;
        }

        if (str_starts_with($this->url, '/storage/')) {
            return asset(ltrim($this->url, '/'));
        }

        return asset('storage/'.ltrim($this->url, '/'));
    }

    /**
     * Return the relative path inside the public disk for uploaded campaign files,
     * or null for external URLs and seeded demo assets.
     */
    public function localStoragePath(): ?string
    {
        if (str_starts_with($this->url, 'http://') || str_starts_with($this->url, 'https://')) {
            return null;
        }

        $relative = str_starts_with($this->url, '/storage/')
            ? substr($this->url, strlen('/storage/'))
            : ltrim($this->url, '/');

        return str_starts_with($relative, 'campaigns/') ? $relative : null;
    }

    public function displayName(): string
    {
        $path = (string) parse_url($this->url, PHP_URL_PATH);
        $name = $path !== '' ? basename($path) : '';

        return $name !== '' ? $name : $this->url;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'image' => 'Image',
            'video' => 'Video',
            'file' => 'File',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Convert standard YouTube watch, short, or embed URLs into an embeddable URL.
     */
    public function youtubeEmbedUrl(): ?string
    {
        if ($this->type !== 'video') {
            return null;
        }

        return self::youtubeEmbedUrlFor($this->url);
    }

    /**
     * Convert a Vimeo link into an embeddable player URL.
     */
    public function vimeoEmbedUrl(): ?string
    {
        if ($this->type !== 'video') {
            return null;
        }

        $parts = parse_url($this->url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = preg_replace('/^(www\.|m\.)/', '', strtolower($parts['host'])) ?? '';
        if ($host !== 'vimeo.com') {
            return null;
        }

        // Accept /123456, /123456/slug and /channels/staffpicks/123456.
        $path = trim((string) ($parts['path'] ?? ''), '/');
        if (! preg_match('#(?:^|/)(\d{5,})$#', $path, $matches)) {
            return null;
        }

        return 'https://player.vimeo.com/video/'.$matches[1];
    }

    /**
     * Embeddable player URL for the supported video providers, if any.
     */
    public function embedUrl(): ?string
    {
        return $this->youtubeEmbedUrl() ?? $this->vimeoEmbedUrl();
    }

    /**
     * Extract an embeddable YouTube URL from any YouTube watch, short, or embed link.
     */
    public static function youtubeEmbedUrlFor(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $host = preg_replace('/^(www\.|m\.)/', '', $host) ?? $host;
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $videoId = null;

        if ($host === 'youtu.be' && $path !== '') {
            $segments = explode('/', $path);
            $videoId = $segments[0] ?? null;
        } elseif ($host === 'youtube.com') {
            if ($path === 'watch' && ! empty($parts['query'])) {
                parse_str($parts['query'], $query);
                $videoId = is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (str_starts_with($path, 'embed/')) {
                $segments = explode('/', $path);
                $videoId = $segments[1] ?? null;
            }
        }

        if ($videoId === null || ! preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
            return null;
        }

        return 'https://www.youtube.com/embed/'.$videoId;
    }

    /**
     * Validate that an external URL matches the selected media type so broken pages aren't embedded.
     */
    public static function externalUrlErrorForType(string $url, string $type): ?string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        $isImageExt = (bool) preg_match('/\.(jpe?g|png|webp|gif|svg|avif)$/', $path);
        $isDirectVideoExt = (bool) preg_match('/\.(mp4|webm|ogg|mov)$/', $path);
        $isFileExt = (bool) preg_match('/\.(pdf|zip|txt|md|docx?|csv|rar|7z|tar|gz)$/', $path);
        $isYoutube = self::youtubeEmbedUrlFor($url) !== null;
        $isVimeo = in_array($host, ['vimeo.com', 'www.vimeo.com'], true)
            && (bool) preg_match('/^\/\d+(\/.*)?$/', $path);
        $isVideoUrl = $isYoutube || $isVimeo || $isDirectVideoExt;

        return match ($type) {
            'image' => match (true) {
                $isVideoUrl => 'This URL points to a video. Switch Media type to Video instead.',
                $isFileExt => 'This URL points to a downloadable file. Switch Media type to File instead.',
                ! $isImageExt => 'For external images, provide a direct image URL ending in .jpg, .png, .webp, .gif, .svg, or .avif (or upload an image file).',
                default => null,
            },
            'video' => match (true) {
                $isImageExt => 'This URL points to an image. Switch Media type to Image instead.',
                $isFileExt => 'This URL points to a downloadable file. Switch Media type to File instead.',
                ! $isVideoUrl => 'For external videos, provide a YouTube/Vimeo link or a direct video URL (.mp4, .webm, .ogg, .mov).',
                default => null,
            },
            'file' => match (true) {
                $isVideoUrl => 'This URL points to a video. Switch Media type to Video instead.',
                $isImageExt => 'This URL points to an image. Switch Media type to Image instead.',
                ! $isFileExt => 'For external files, provide a direct link to a downloadable file (e.g. .pdf, .zip, .txt, .md, .doc, .docx).',
                default => null,
            },
            default => null,
        };
    }

    public function isDirectVideo(): bool
    {
        if ($this->type !== 'video') {
            return false;
        }

        $path = strtolower((string) parse_url($this->url, PHP_URL_PATH));

        return (bool) preg_match('/\.(mp4|webm|ogg|mov)$/', $path);
    }
}
