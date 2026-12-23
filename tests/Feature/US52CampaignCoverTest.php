<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class US52CampaignCoverTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * A real 1x1 PNG so the upload tests do not depend on the GD extension,
     * which is not installed in every development environment.
     */
    private function fakeImage(string $name = 'cover.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGP4/x8AAwAB//wl3FEAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_a_creator_can_upload_a_cover_when_creating_a_campaign(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs(User::findOrFail(2))
            ->post(route('campaigns.store'), [
                'title' => 'A campaign with a cover',
                'description' => 'A campaign made for the cover upload test.',
                'category_id' => 1,
                'goal' => 500,
                'deadline' => now()->addMonth()->toDateTimeString(),
                'pay_opening_fee' => '1',
                'cover_image' => $this->fakeImage('cover.png'),
            ])->assertSessionHasNoErrors();

        $campaign = Campaign::where('title', 'A campaign with a cover')->firstOrFail();
        $disk->assertExists($campaign->cover_path);

        $url = $campaign->coverUrl();
        $this->assertNotNull($url);
        $this->get(route('campaigns.show', $campaign))->assertOk()->assertSee($url);
        $this->get(route('home'))->assertOk()->assertSee($url);
        $this->get(route('campaigns.index'))->assertOk()->assertSee($url);
        $this->getJson(route('api.campaigns.index'))
            ->assertOk()->assertJsonFragment(['id' => $campaign->id, 'cover_url' => $url]);
    }

    public function test_the_creator_can_add_replace_and_remove_a_cover_from_an_existing_campaign(): void
    {
        $disk = Storage::fake('public');
        $campaign = Campaign::findOrFail(1);
        $edit = route('campaigns.update', $campaign);
        $fields = $campaign->only('title', 'description', 'category_id');

        $seededCover = $campaign->coverUrl();
        $this->assertNotNull($seededCover);
        $this->get(route('campaigns.index'))->assertSee($seededCover);

        $this->actingAs(User::findOrFail($campaign->user_id));

        $this->from(route('campaigns.edit', $campaign))->post($edit, $fields + [
            '_method' => 'PUT',
            'cover_image' => $this->fakeImage('first.png'),
        ])->assertSessionHasNoErrors();
        $firstCover = $campaign->refresh()->cover_path;
        $disk->assertExists($firstCover);

        $this->put($edit, $fields)->assertSessionHasNoErrors();
        $this->assertSame($firstCover, $campaign->refresh()->cover_path);

        $this->post($edit, $fields + [
            '_method' => 'PUT',
            'cover_image' => $this->fakeImage('second.png'),
        ])->assertSessionHasNoErrors();
        $secondCover = $campaign->refresh()->cover_path;
        $disk->assertExists($secondCover);
        $disk->assertMissing($firstCover);

        $this->put($edit, $fields + ['remove_cover' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($campaign->refresh()->coverUrl());
        $disk->assertMissing($secondCover);
    }

    public function test_cover_changes_require_an_authorized_creator_and_a_valid_image(): void
    {
        $disk = Storage::fake('public');
        $campaign = Campaign::findOrFail(1);
        $form = $campaign->only('title', 'description', 'category_id');
        $url = route('campaigns.update', $campaign);

        $this->actingAs(User::findOrFail(3))->put($url, $form + [
            'cover_image' => $this->fakeImage('cover.png'),
        ])->assertForbidden();

        $fakeImage = tempnam(sys_get_temp_dir(), 'us52-cover-');
        file_put_contents($fakeImage, 'plain text');

        try {
            $this->actingAs(User::findOrFail($campaign->user_id))->put($url, $form + [
                'cover_image' => new UploadedFile($fakeImage, 'fake.png', 'image/png', null, true),
            ])->assertSessionHasErrors('cover_image');
        } finally {
            unlink($fakeImage);
        }

        $this->put($url, $form + [
            'cover_image' => $this->fakeImage('cover.png'),
            'remove_cover' => '1',
        ])->assertSessionHasErrors('cover_image');

        $this->assertNotNull($campaign->refresh()->coverUrl());
        $this->assertSame([], $disk->allFiles());
    }
}
