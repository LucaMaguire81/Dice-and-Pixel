<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class US35CampaignMediaTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US35: guests are redirected to login for all media management routes.
     */
    public function test_guest_is_redirected_to_login_from_media_management_routes(): void
    {
        $this->get('/campaigns/1/media')->assertRedirect('/login');
        $this->post('/campaigns/1/media', [
            'media_type' => 'image',
            'media_url' => 'https://example.com/test.png',
        ])->assertRedirect('/login');
        $this->delete('/campaigns/1/media/1')->assertRedirect('/login');
    }

    /**
     * US35 (OWN): another authenticated user gets 403 when viewing, adding, or deleting media on someone else's campaign.
     */
    public function test_other_user_cannot_manage_add_or_delete_another_creators_media(): void
    {
        $otherUser = User::findOrFail(3);

        $this->actingAs($otherUser)->get('/campaigns/1/media')->assertForbidden();

        $this->actingAs($otherUser)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/hijack.png',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete('/campaigns/1/media/1')
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => 1, 'campaign_id' => 1]);
    }

    /**
     * US35: creator can upload image, video, and file media stored on the public disk.
     */
    public function test_creator_can_upload_image_video_and_file_media(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);

        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $mp4Bytes = hex2bin('00000018667479706d703432000000006d70343269736f6d');
        $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n";

        $imageFile = UploadedFile::fake()->createWithContent('screenshot.png', $pngBytes);
        $videoFile = UploadedFile::fake()->createWithContent('trailer.mp4', $mp4Bytes);
        $docFile = UploadedFile::fake()->createWithContent('presskit.pdf', $pdfBytes);

        $previousCount = Media::where('campaign_id', 1)->count();
        $previousMaxId = (int) Media::where('campaign_id', 1)->max('id');

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_file' => $imageFile,
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'video',
                'media_file' => $videoFile,
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'file',
                'media_file' => $docFile,
            ])
            ->assertRedirect('/campaigns/1/media');

        $uploadedMedia = Media::where('campaign_id', 1)->where('id', '>', $previousMaxId)->get();
        $this->assertCount(3, $uploadedMedia);

        foreach ($uploadedMedia as $item) {
            $this->assertSame($creator->id, $item->user_id);
            $localPath = $item->localStoragePath();
            $this->assertNotNull($localPath);
            Storage::disk('public')->assertExists($localPath);
        }

        $manageResponse = $this->actingAs($creator)->get('/campaigns/1/media');
        $manageResponse->assertStatus(200);
        $manageResponse->assertSee('Image');
        $manageResponse->assertSee('Video');
        $manageResponse->assertSee('File');

        $publicResponse = $this->get('/campaigns/1');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Media Gallery ('.($previousCount + 3).')');
        $publicResponse->assertSee('<video', false);
        $publicResponse->assertSee($uploadedMedia->firstWhere('type', 'file')->displayName());
    }

    /**
     * US35: creator can add external media URLs including YouTube links rendered as embeds publicly.
     */
    public function test_creator_can_add_external_media_urls_including_youtube_embed(): void
    {
        $creator = User::findOrFail(2);
        $viewer = User::findOrFail(4);

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/gallery/concept-art.png',
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'video',
                'media_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'file',
                'media_url' => 'https://example.com/docs/rulebook.pdf',
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->assertDatabaseHas('media', [
            'campaign_id' => 1,
            'type' => 'image',
            'url' => 'https://example.com/gallery/concept-art.png',
        ]);
        $this->assertDatabaseHas('media', [
            'campaign_id' => 1,
            'type' => 'video',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $this->assertDatabaseHas('media', [
            'campaign_id' => 1,
            'type' => 'file',
            'url' => 'https://example.com/docs/rulebook.pdf',
        ]);

        $viewerResponse = $this->actingAs($viewer)->get('/campaigns/1');
        $viewerResponse->assertStatus(200);
        $viewerResponse->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ');
        $viewerResponse->assertSee('https://example.com/gallery/concept-art.png');
        $viewerResponse->assertSee('rulebook.pdf');
        $viewerResponse->assertDontSee('Manage Media');
    }

    /**
     * US35: validation rejects missing source, both sources together, invalid URL scheme, and wrong file MIME.
     */
    public function test_media_validation_rejects_missing_source_both_sources_invalid_url_and_wrong_file_type(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $missingSource = $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
            ]);
        $missingSource->assertRedirect('/campaigns/1/media');
        $missingSource->assertSessionHasErrors(['media_file']);

        $bothSources = $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_file' => UploadedFile::fake()->createWithContent('both.png', $pngBytes),
                'media_url' => 'https://example.com/both.png',
            ]);
        $bothSources->assertRedirect('/campaigns/1/media');
        $bothSources->assertSessionHasErrors(['media_url']);

        $badUrl = $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'javascript:alert(1)',
            ]);
        $badUrl->assertRedirect('/campaigns/1/media');
        $badUrl->assertSessionHasErrors(['media_url']);

        $wrongType = $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_file' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
            ]);
        $wrongType->assertRedirect('/campaigns/1/media');
        $wrongType->assertSessionHasErrors(['media_file']);
    }

    /**
     * US35: creator can delete uploaded and external media, removing uploaded local files from disk.
     */
    public function test_creator_can_delete_uploaded_and_external_media_and_local_file_is_removed(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_file' => UploadedFile::fake()->createWithContent('remove-me.png', $pngBytes),
            ])
            ->assertRedirect('/campaigns/1/media');

        $uploaded = Media::where('campaign_id', 1)->orderByDesc('id')->firstOrFail();
        $storedPath = $uploaded->localStoragePath();
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($creator)
            ->delete("/campaigns/1/media/{$uploaded->id}")
            ->assertRedirect('/campaigns/1/media');

        $this->assertDatabaseMissing('media', ['id' => $uploaded->id]);
        Storage::disk('public')->assertMissing($storedPath);

        // Delete seeded external URL media id 1 as well
        $this->actingAs($creator)
            ->delete('/campaigns/1/media/1')
            ->assertRedirect('/campaigns/1/media');

        $this->assertDatabaseMissing('media', ['id' => 1]);
    }

    /**
     * US35: deleting a media item that belongs to another campaign returns 404.
     */
    public function test_deleting_media_belonging_to_different_campaign_returns_404(): void
    {
        $creator = User::findOrFail(2);

        // Media ID 2 belongs to campaign 2 in seeded data
        $this->actingAs($creator)
            ->delete('/campaigns/1/media/2')
            ->assertNotFound();

        $this->assertDatabaseHas('media', ['id' => 2, 'campaign_id' => 2]);
    }

    /**
     * US35: archived or suspended campaigns cannot have media viewed or modified via management routes.
     */
    public function test_media_management_is_blocked_on_archived_and_suspended_campaigns(): void
    {
        $creator = User::findOrFail(2);

        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::table('campaign')->where('id', 1)->update(['status' => 'archived']);

        $this->actingAs($creator)
            ->get('/campaigns/1/media')
            ->assertRedirect('/campaigns/1')
            ->assertSessionHasErrors(['status']);

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/archived.png',
            ])
            ->assertRedirect('/campaigns/1')
            ->assertSessionHasErrors(['status']);

        DB::table('campaign')->where('id', 1)->update(['status' => 'suspended']);

        $this->actingAs($creator)
            ->get('/campaigns/1/media')
            ->assertRedirect('/campaigns/1')
            ->assertSessionHasErrors(['status']);
    }

    /**
     * US35: a campaign cannot exceed Media::MAX_ITEMS_PER_CAMPAIGN items.
     */
    public function test_media_upload_enforces_maximum_items_per_campaign(): void
    {
        $creator = User::findOrFail(2);
        $existingCount = Media::where('campaign_id', 1)->count();

        for ($i = $existingCount; $i < Media::MAX_ITEMS_PER_CAMPAIGN; $i++) {
            Media::create([
                'url' => "https://example.com/item-{$i}.png",
                'type' => 'image',
                'campaign_id' => 1,
                'user_id' => $creator->id,
                'administrator_id' => null,
            ]);
        }

        $response = $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/overflow.png',
            ]);

        $response->assertRedirect('/campaigns/1/media');
        $response->assertSessionHasErrors(['media_file']);
        $this->assertSame(Media::MAX_ITEMS_PER_CAMPAIGN, Media::where('campaign_id', 1)->count());
    }

    /**
     * US35: external media URLs must match the selected media type so broken pages are not embedded.
     */
    public function test_external_media_url_must_match_selected_media_type(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasErrors(['media_url']);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'video',
                'media_url' => 'https://example.com/screenshot.png',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasErrors(['media_url']);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/about',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasErrors(['media_url']);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'file',
                'media_url' => 'https://example.com/about',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasErrors(['media_url']);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => 'https://example.com/docs/rulebook.pdf',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasErrors(['media_url']);

        $this->actingAs($creator)
            ->post('/campaigns/1/media', [
                'media_type' => 'video',
                'media_url' => 'https://vimeo.com/123456789',
            ])
            ->assertRedirect('/campaigns/1/media')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('media', [
            'campaign_id' => 1,
            'type' => 'video',
            'url' => 'https://vimeo.com/123456789',
        ]);
    }

    /**
     * US35: only http(s) URLs are accepted, and array inputs fail validation
     * rather than raising a 500 from a string cast.
     */
    public function test_media_urls_reject_other_schemes_and_array_inputs(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);

        foreach (['data:image/png;base64,iVBORw0KGgo=', 'ftp://example.com/cover.png'] as $url) {
            $response = $this->actingAs($creator)
                ->from('/campaigns/1/media')
                ->post('/campaigns/1/media', [
                    'media_type' => 'image',
                    'media_url' => $url,
                ]);

            $response->assertRedirect('/campaigns/1/media');
            $response->assertSessionHasErrors(['media_url']);
        }

        $arrayInput = $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_url' => ['https://example.com/one.png'],
            ]);

        $arrayInput->assertRedirect('/campaigns/1/media');
        $arrayInput->assertSessionHasErrors(['media_file']);

        $this->assertDatabaseMissing('media', [
            'campaign_id' => 1,
            'url' => 'ftp://example.com/cover.png',
        ]);
    }

    /**
     * US35: an uploaded file is stored with a readable name instead of a hash, so
     * the gallery and the download link do not show an opaque filename.
     */
    public function test_uploaded_files_keep_a_readable_name_in_the_gallery(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'image',
                'media_file' => UploadedFile::fake()->createWithContent('Concept Art.png', $pngBytes),
            ])
            ->assertRedirect('/campaigns/1/media');

        $media = Media::where('campaign_id', 1)->latest('id')->firstOrFail();

        $this->assertStringStartsWith('campaigns/1/concept-art-', $media->url);
        $this->assertStringEndsWith('.png', $media->url);
        Storage::disk('public')->assertExists($media->url);
        $this->assertStringContainsString('concept-art-', $media->displayName());
    }

    /**
     * US35 + US33: permanently deleting a campaign reclaims the uploaded files, so
     * storage does not keep leaking the media of campaigns that no longer exist.
     */
    public function test_deleting_a_campaign_removes_its_uploaded_media_files(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);
        $category = Category::firstOrFail();

        // A campaign without contributions is deleted permanently, which is the
        // path that drops the media rows and must drop the files with them.
        $campaign = Campaign::create([
            'title' => 'US35 Media Teardown Campaign',
            'description' => 'Temporary campaign used to verify media cleanup on deletion.',
            'goal' => 1000.00,
            'deadline' => now()->addDays(15),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $creator->id,
        ]);

        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $this->actingAs($creator)
            ->from("/campaigns/{$campaign->id}/media")
            ->post("/campaigns/{$campaign->id}/media", [
                'media_type' => 'image',
                'media_file' => UploadedFile::fake()->createWithContent('teardown.png', $pngBytes),
            ])
            ->assertRedirect("/campaigns/{$campaign->id}/media");

        $storedPath = Media::where('campaign_id', $campaign->id)->latest('id')->firstOrFail()->url;
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($creator)
            ->delete("/campaigns/{$campaign->id}")
            ->assertRedirect('/campaigns');

        Storage::disk('public')->assertMissing($storedPath);
        Storage::disk('public')->assertDirectoryEmpty('campaigns/'.$campaign->id);
    }

    /**
     * US35: Vimeo links are accepted by validation, so they must actually embed.
     */
    public function test_vimeo_links_are_embedded_in_the_gallery(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->from('/campaigns/1/media')
            ->post('/campaigns/1/media', [
                'media_type' => 'video',
                'media_url' => 'https://vimeo.com/76979871',
            ])
            ->assertRedirect('/campaigns/1/media');

        $this->get('/campaigns/1')
            ->assertOk()
            ->assertSee('https://player.vimeo.com/video/76979871');
    }
}
