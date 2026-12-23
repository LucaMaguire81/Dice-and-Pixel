<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class US30DeleteAccountTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R109 (USR): guests are redirected to login when attempting account deletion.
     */
    public function test_guest_is_redirected_to_login_when_posting_account_deletion(): void
    {
        $this->delete('/users/2', [
            'current_password' => 'password123',
            'confirm_delete' => '1',
        ])->assertRedirect('/login');
    }

    /**
     * R109 (OWN): another authenticated user gets 403 when attempting to delete someone else's account.
     */
    public function test_other_user_cannot_delete_another_users_account(): void
    {
        $other = User::findOrFail(3);

        $this->actingAs($other)
            ->delete('/users/2', [
                'current_password' => 'password123',
                'confirm_delete' => '1',
            ])
            ->assertForbidden();

        $target = User::findOrFail(2);
        $this->assertSame('active', $target->status);
        $this->assertSame('creator1@diceandpixel.pt', $target->email);
    }

    /**
     * R109: profile and edit views show the delete account controls only to the active owner.
     */
    public function test_owner_sees_delete_account_section_on_profile_and_edit_pages(): void
    {
        $passwordUser = User::findOrFail(2);
        $googleUser = User::findOrFail(5);

        $profileResponse = $this->actingAs($passwordUser)->get("/users/{$passwordUser->id}");
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee('Delete Account');

        $editResponse = $this->actingAs($passwordUser)->get("/users/{$passwordUser->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Delete Account');
        $editResponse->assertSee('name="current_password"', false);
        $editResponse->assertSee('name="confirm_delete"', false);

        $googleEditResponse = $this->actingAs($googleUser)->get("/users/{$googleUser->id}/edit");
        $googleEditResponse->assertStatus(200);
        $googleEditResponse->assertSee('Delete Account');
        $googleEditResponse->assertDontSee('name="current_password"', false);
        $googleEditResponse->assertSee('name="confirm_delete"', false);
    }

    /**
     * R109: missing confirmation checkbox and wrong password fail validation.
     */
    public function test_account_deletion_requires_confirmation_and_valid_password(): void
    {
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)
            ->from("/users/{$user->id}/edit")
            ->delete("/users/{$user->id}", [
                'current_password' => 'wrong-password',
            ]);

        $response->assertRedirect("/users/{$user->id}/edit");
        $response->assertSessionHasErrors(['current_password', 'confirm_delete']);
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame('active', $user->status);
    }

    /**
     * R109 (TRAN04, BR10): deleting a creator account anonymizes the user row, removes photo,
     * deletes notifications/follows/reset tokens, archives active campaigns, and logs out.
     */
    public function test_creator_account_deletion_anonymizes_user_archives_active_campaigns_and_logs_out(): void
    {
        Storage::fake('public');

        $creator = User::findOrFail(2);
        $oldEmail = $creator->email;
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $photo = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);

        $this->actingAs($creator)->put("/users/{$creator->id}", [
            'name' => 'Creator One',
            'contact_details' => 'Discord: @creator1',
            'photo' => $photo,
        ])->assertRedirect("/users/{$creator->id}");

        $creator->refresh();
        $storedPhoto = $creator->photo;
        $this->assertNotNull($storedPhoto);
        Storage::disk('public')->assertExists($storedPhoto);

        DB::table('follow')->insert([
            'user_id' => $creator->id,
            'campaign_id' => 2,
            'followed_at' => now(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $oldEmail,
            'token' => 'reset-token-sample',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($creator)->delete("/users/{$creator->id}", [
            'current_password' => 'password123',
            'confirm_delete' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();

        Storage::disk('public')->assertMissing($storedPhoto);
        $this->assertDatabaseMissing('notification', ['user_id' => $creator->id]);
        $this->assertDatabaseMissing('follow', ['user_id' => $creator->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $oldEmail]);

        $this->assertDatabaseHas('campaign', [
            'id' => 1,
            'user_id' => $creator->id,
            'status' => 'archived',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $creator->id,
            'name' => 'Deleted user',
            'email' => 'deleted+2@deleted.local',
            'photo' => null,
            'contact_details' => null,
            'password_hash' => null,
            'google_id' => null,
            'status' => 'banned',
        ]);

        $this->post('/login', [
            'email' => $oldEmail,
            'password' => 'password123',
        ]);
        $this->assertGuest();
    }

    /**
     * R109 (TRAN04, BR10): backer deletion anonymizes contributions while preserving totals and comments.
     */
    public function test_backer_account_deletion_anonymizes_contributions_and_preserves_comments(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->delete("/users/{$backer->id}", [
            'current_password' => 'password123',
            'confirm_delete' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();

        $this->assertDatabaseHas('contribution', [
            'id' => 1,
            'user_id' => null,
            'is_anonymous' => true,
            'campaign_id' => 1,
        ]);
        $this->assertDatabaseHas('contribution', [
            'id' => 2,
            'user_id' => null,
            'is_anonymous' => true,
            'campaign_id' => 1,
        ]);
        $this->assertDatabaseHas('monetary_contribution', [
            'id' => 1,
            'amount' => 500.00,
        ]);
        $this->assertDatabaseHas('comment', [
            'id' => 1,
            'user_id' => $backer->id,
            'content' => 'Looks great! The pixel art really stands out.',
        ]);

        $campaignResponse = $this->get('/campaigns/1');
        $campaignResponse->assertStatus(200);
        $campaignResponse->assertSee('Deleted user');
        $campaignResponse->assertDontSee('backer@diceandpixel.pt');
    }

    /**
     * R109: Google-only accounts (without password_hash) can confirm deletion without a password.
     */
    public function test_google_only_user_can_delete_account_without_password(): void
    {
        $googleUser = User::findOrFail(5);

        $response = $this->actingAs($googleUser)->delete("/users/{$googleUser->id}", [
            'confirm_delete' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'id' => $googleUser->id,
            'name' => 'Deleted user',
            'email' => 'deleted+5@deleted.local',
            'google_id' => null,
            'password_hash' => null,
            'status' => 'banned',
        ]);

        $this->assertDatabaseHas('contribution', [
            'id' => 3,
            'user_id' => null,
            'is_anonymous' => true,
        ]);
    }

    /**
     * Guard: the sole remaining administrator cannot self-delete.
     */
    public function test_last_administrator_cannot_delete_account(): void
    {
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)
            ->from("/users/{$admin->id}/edit")
            ->delete("/users/{$admin->id}", [
                'current_password' => 'password123',
                'confirm_delete' => '1',
            ]);

        $response->assertRedirect("/users/{$admin->id}/edit");
        $response->assertSessionHasErrors(['delete_account']);
        $this->assertAuthenticatedAs($admin);

        $admin->refresh();
        $this->assertSame('active', $admin->status);
    }

    /**
     * R109 (TRAN04): a non-last administrator without categories can delete the account;
     * the administrator row is removed and the shared rows pointing at it are detached.
     */
    public function test_administrator_account_deletion_removes_administrator_row_and_detaches_links(): void
    {
        $admin = User::findOrFail(2);

        DB::table('administrator')->insert([
            'id' => $admin->id,
            'permissions' => 'moderation',
        ]);
        DB::table('media')->insert([
            'url' => '/storage/demo/admin-upload.png',
            'type' => 'image',
            'campaign_id' => 1,
            'user_id' => $admin->id,
            'administrator_id' => $admin->id,
        ]);
        $mediaId = (int) DB::table('media')->max('id');
        DB::table('account_appeal')->insert([
            'user_id' => 4,
            'message' => 'I believe my account was suspended by mistake.',
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
        ]);
        $appealId = (int) DB::table('account_appeal')->max('id');

        $response = $this->actingAs($admin)->delete("/users/{$admin->id}", [
            'current_password' => 'password123',
            'confirm_delete' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();

        $this->assertDatabaseMissing('administrator', ['id' => $admin->id]);
        $this->assertDatabaseHas('media', ['id' => $mediaId, 'administrator_id' => null]);
        $this->assertDatabaseHas('account_appeal', ['id' => $appealId, 'reviewed_by' => null]);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Deleted user',
            'email' => 'deleted+2@deleted.local',
            'password_hash' => null,
            'status' => 'banned',
        ]);
    }

    /**
     * R109: an administrator still owning categories must hand them over before deleting the account.
     */
    public function test_administrator_owning_categories_cannot_delete_account(): void
    {
        $admin = User::findOrFail(2);

        DB::table('administrator')->insert([
            'id' => $admin->id,
            'permissions' => 'moderation',
        ]);
        DB::table('category')->insert([
            'name' => 'Admin Owned Category',
            'description' => 'Category owned by the administrator deleting the account.',
            'administrator_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->from("/users/{$admin->id}/edit")
            ->delete("/users/{$admin->id}", [
                'current_password' => 'password123',
                'confirm_delete' => '1',
            ]);

        $response->assertRedirect("/users/{$admin->id}/edit");
        $response->assertSessionHasErrors(['delete_account']);
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('administrator', ['id' => $admin->id]);
    }
}
