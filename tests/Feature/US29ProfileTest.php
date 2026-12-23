<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class US29ProfileTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R106 / R107 / R108 (USR): guests are redirected to login for all profile routes.
     */
    public function test_guest_is_redirected_to_login_from_profile_routes(): void
    {
        $this->get('/users/2')->assertRedirect('/login');
        $this->get('/users/2/edit')->assertRedirect('/login');
        $this->put('/users/2', ['name' => 'Test'])->assertRedirect('/login');
    }

    /**
     * R106 (USR / OWN): an authenticated user viewing their own profile sees details,
     * edit button, created campaigns, contributions, and followed campaigns.
     */
    public function test_authenticated_user_can_view_own_profile(): void
    {
        $creator = User::findOrFail(2);
        $response = $this->actingAs($creator)->get("/users/{$creator->id}");

        $response->assertStatus(200);
        $response->assertSee($creator->name);
        $response->assertSee($creator->email);
        $response->assertSee('Edit Profile');
        $response->assertSee('Neon Depths');
        $response->assertSee('My contributions');
        $response->assertSee('Followed campaigns');
    }

    /**
     * R106 (USR): another authenticated user can view a profile, but does not see
     * the Edit Profile control, archived campaigns, or private owner sections.
     */
    public function test_authenticated_user_can_view_another_users_profile_without_private_controls(): void
    {
        $viewer = User::findOrFail(3);
        $target = User::findOrFail(2);
        $category = Category::firstOrFail();

        Campaign::create([
            'title' => 'Secret Archived Project',
            'description' => 'Should stay hidden from other users.',
            'goal' => 1500.00,
            'deadline' => now()->addDays(20),
            'status' => 'archived',
            'is_opening_fee_paid' => false,
            'category_id' => $category->id,
            'user_id' => $target->id,
        ]);

        $response = $this->actingAs($viewer)->get("/users/{$target->id}");

        $response->assertStatus(200);
        $response->assertSee($target->name);
        $response->assertSee('Neon Depths');
        $response->assertDontSee('Edit Profile');
        $response->assertDontSee('Secret Archived Project');
        $response->assertDontSee('View all my campaigns');
        $response->assertDontSee('View all contributions');
        $response->assertDontSee('View all followed campaigns');
        $response->assertDontSee('Followed campaigns');
    }

    /**
     * R106: requesting a non-existent user profile returns 404.
     */
    public function test_viewing_nonexistent_profile_returns_404(): void
    {
        $viewer = User::findOrFail(2);

        $this->actingAs($viewer)->get('/users/999999')->assertNotFound();
    }

    /**
     * R107 (USR, OWN): the profile owner can access the edit profile form.
     */
    public function test_owner_can_view_edit_profile_form(): void
    {
        $user = User::findOrFail(2);

        $response = $this->actingAs($user)->get("/users/{$user->id}/edit");

        $response->assertStatus(200);
        $response->assertSee('Edit Profile');
        $response->assertSee($user->name);
        $response->assertSee('Save Changes');
    }

    /**
     * R107 / R108 (OWN): another authenticated user gets 403 on edit form and update action.
     */
    public function test_other_user_cannot_view_or_submit_edit_profile(): void
    {
        $other = User::findOrFail(3);

        $this->actingAs($other)->get('/users/2/edit')->assertForbidden();
        $this->actingAs($other)
            ->put('/users/2', ['name' => 'Hijacked Name'])
            ->assertForbidden();
    }

    /**
     * R108 (OWN): the profile owner can update name, contact details, and upload a photo.
     */
    public function test_owner_can_update_name_contact_details_and_photo(): void
    {
        Storage::fake('public');

        $user = User::findOrFail(4);
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $photo = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);

        $response = $this->actingAs($user)->put("/users/{$user->id}", [
            'name' => 'Updated Backer',
            'contact_details' => 'Discord: @backer_dev',
            'photo' => $photo,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/users/{$user->id}");

        $user->refresh();

        $this->assertSame('Updated Backer', $user->name);
        $this->assertSame('Discord: @backer_dev', $user->contact_details);
        $this->assertNotNull($user->photo);
        Storage::disk('public')->assertExists($user->photo);

        $profileResponse = $this->actingAs($user)->get("/users/{$user->id}");
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee('Updated Backer');
        $profileResponse->assertSee('Discord: @backer_dev');
        $profileResponse->assertSee($user->photoUrl());
    }

    /**
     * R108: invalid inputs redirect back to /users/{id}/edit with validation errors.
     */
    public function test_invalid_profile_update_redirects_back_to_edit_form_with_errors(): void
    {
        Storage::fake('public');

        $user = User::findOrFail(4);
        $invalidFile = UploadedFile::fake()->createWithContent('notes.txt', 'not an image');

        $response = $this->actingAs($user)->put("/users/{$user->id}", [
            'name' => '',
            'photo' => $invalidFile,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/users/{$user->id}/edit");
        $response->assertSessionHasErrors(['name', 'photo']);
    }

    /**
     * R108: profile update rejects name and contact details exceeding maximum lengths.
     */
    public function test_profile_update_rejects_excessive_lengths(): void
    {
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)->put("/users/{$user->id}", [
            'name' => str_repeat('a', User::MAX_NAME_LENGTH + 1),
            'contact_details' => str_repeat('b', User::MAX_CONTACT_DETAILS_LENGTH + 1),
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/users/{$user->id}/edit");
        $response->assertSessionHasErrors(['name', 'contact_details']);
    }
}
