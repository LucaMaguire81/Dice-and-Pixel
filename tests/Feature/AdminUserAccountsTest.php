<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserAccountsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guest access is blocked by the auth middleware.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/users/create')->assertRedirect('/login');
        $this->get('/admin/users/4')->assertRedirect('/login');
        $this->get('/admin/users/4/edit')->assertRedirect('/login');
    }

    /**
     * Only administrators may search, view, create or edit accounts.
     */
    public function test_non_admin_cannot_manage_users(): void
    {
        $backer = $this->backer();

        $this->actingAs($backer)->get('/admin/users')->assertForbidden();
        $this->actingAs($backer)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($backer)->get('/admin/users/4')->assertForbidden();
        $this->actingAs($backer)->get('/admin/users/4/edit')->assertForbidden();
        $this->actingAs($backer)->post('/admin/users', [])->assertForbidden();
        $this->actingAs($backer)->put('/admin/users/4', [])->assertForbidden();
    }

    /**
     * Search by name/email and filter by status and role.
     */
    public function test_admin_can_search_and_filter_users(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Manage users')
            ->assertSee('backer@diceandpixel.pt');

        $this->actingAs($admin)
            ->get('/admin/users?q=Ana')
            ->assertOk()
            ->assertSee('Ana Backer')
            ->assertDontSee('Rui Backer');

        $this->actingAs($admin)
            ->get('/admin/users?q=rui@diceandpixel.pt')
            ->assertOk()
            ->assertSee('Rui Backer')
            ->assertDontSee('Ana Backer');

        $this->actingAs($admin)
            ->get('/admin/users?status=suspended')
            ->assertOk()
            ->assertSee('suspended@diceandpixel.pt')
            ->assertDontSee('backer@diceandpixel.pt');

        $this->actingAs($admin)
            ->get('/admin/users?role=admin')
            ->assertOk()
            ->assertSee('admin@diceandpixel.pt')
            ->assertDontSee('backer@diceandpixel.pt');

        $this->actingAs($admin)
            ->get('/admin/users?role=user')
            ->assertOk()
            ->assertSee('backer@diceandpixel.pt')
            ->assertDontSee('admin@diceandpixel.pt');
    }

    /**
     * The account detail page shows identity and activity counters.
     */
    public function test_admin_can_view_an_account(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/users/4')
            ->assertOk()
            ->assertSee('Backer')
            ->assertSee('backer@diceandpixel.pt')
            ->assertSee('Campaigns created')
            ->assertSee('Contributions');
    }

    /**
     * Creating a regular account hashes the password and does not grant admin.
     */
    public function test_admin_can_create_a_user_account(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/users', [
            'name' => 'New Tester',
            'email' => 'new.tester@example.com',
            'contact_details' => 'discord: tester',
            'status' => 'active',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $user = User::where('email', 'new.tester@example.com')->firstOrFail();

        $response->assertRedirect(route('admin.users.show', $user->id));
        $response->assertSessionHasNoErrors();

        $this->assertSame('New Tester', $user->name);
        $this->assertSame('active', $user->status);
        $this->assertSame('discord: tester', $user->contact_details);
        $this->assertTrue(Hash::check('secret123', $user->password_hash));
        $this->assertDatabaseMissing('administrator', ['id' => $user->id]);
    }

    /**
     * The create form can grant administrator access in the same transaction.
     */
    public function test_admin_can_create_an_administrator(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'name' => 'Second Admin',
            'email' => 'second.admin@example.com',
            'status' => 'active',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_admin' => '1',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'second.admin@example.com')->firstOrFail();

        $this->assertDatabaseHas('administrator', [
            'id' => $user->id,
            'permissions' => 'full',
        ]);
        $this->assertTrue($user->isAdmin());
    }

    /**
     * Create validates required fields, enum values, password rules and email uniqueness.
     */
    public function test_create_validates_input(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/users', [
            'name' => '',
            'email' => 'backer@diceandpixel.pt',
            'status' => 'not-a-status',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'status', 'password']);
        $this->assertDatabaseCount('users', 11);
    }

    /**
     * Editing identity, contact details and status keeps the current password.
     */
    public function test_admin_can_update_a_user_account(): void
    {
        $user = $this->backer();
        $originalPassword = $user->password_hash;

        $response = $this->actingAs($this->admin())->put("/admin/users/{$user->id}", [
            'name' => 'Backer Renamed',
            'email' => 'backer.renamed@diceandpixel.pt',
            'contact_details' => '',
            'status' => 'suspended',
        ]);

        $response->assertRedirect(route('admin.users.show', $user->id));
        $response->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Backer Renamed', $user->name);
        $this->assertSame('backer.renamed@diceandpixel.pt', $user->email);
        $this->assertSame('suspended', $user->status);
        $this->assertNull($user->contact_details);
        $this->assertSame($originalPassword, $user->password_hash);
    }

    /**
     * Updating an account without changing the email must pass the unique rule.
     */
    public function test_admin_can_keep_the_same_email_when_editing(): void
    {
        $user = $this->backer();

        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", [
            'name' => 'Same Email',
            'email' => $user->email,
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Same Email', $user->refresh()->name);
    }

    /**
     * A password can be reset and the account promoted to administrator.
     */
    public function test_admin_can_reset_a_password_and_promote_a_user(): void
    {
        $user = $this->backer();

        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'status' => 'active',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
            'is_admin' => '1',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('newsecret123', $user->password_hash));
        $this->assertDatabaseHas('administrator', ['id' => $user->id]);
    }

    /**
     * An administrator cannot suspend, ban or demote themselves.
     */
    public function test_admin_cannot_lock_themselves_out(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'status' => 'banned',
        ])->assertSessionHasErrors('status');

        $this->assertSame('active', $admin->refresh()->status);
        $this->assertDatabaseHas('administrator', ['id' => $admin->id]);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'status' => 'active',
        ])->assertSessionHasErrors('is_admin');

        $this->assertDatabaseHas('administrator', ['id' => $admin->id]);
    }

    /**
     * An administrator who owns categories cannot be demoted (would break the FK).
     */
    public function test_admin_cannot_demote_an_administrator_who_owns_categories(): void
    {
        $owner = $this->admin();
        $other = $this->createAdministrator('other.admin@example.com');

        $this->actingAs($other)->put("/admin/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'status' => 'active',
        ])->assertSessionHasErrors('is_admin');

        $this->assertDatabaseHas('administrator', ['id' => $owner->id]);
    }

    /**
     * Another administrator without category responsibilities can be demoted.
     */
    public function test_admin_can_demote_an_administrator_without_categories(): void
    {
        $admin = $this->admin();
        $other = $this->createAdministrator('demote.me@example.com');

        $this->actingAs($admin)->put("/admin/users/{$other->id}", [
            'name' => $other->name,
            'email' => $other->email,
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('administrator', ['id' => $other->id]);
    }

    /**
     * Demoting an administrator who reviewed an appeal must not break the
     * account_appeal.reviewed_by foreign key.
     */
    public function test_admin_can_demote_an_administrator_who_reviewed_an_appeal(): void
    {
        $admin = $this->admin();
        $other = $this->createAdministrator('appeal.admin@example.com');
        $backer = $this->backer();

        $appealId = DB::table('account_appeal')->insertGetId([
            'user_id' => $backer->id,
            'message' => 'Please review my suspension.',
            'status' => 'accepted',
            'reviewed_by' => $other->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($admin)->put("/admin/users/{$other->id}", [
            'name' => $other->name,
            'email' => $other->email,
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('administrator', ['id' => $other->id]);
        $this->assertNull(DB::table('account_appeal')->where('id', $appealId)->value('reviewed_by'));
    }

    /**
     * Demoting an administrator who moderated media must not break the media FK.
     */
    public function test_admin_can_demote_an_administrator_who_moderated_media(): void
    {
        $admin = $this->admin();
        $other = $this->createAdministrator('media.admin@example.com');

        DB::table('media')->insert([
            'url' => 'https://example.com/moderated-media.png',
            'type' => 'image',
            'campaign_id' => 1,
            'user_id' => 2,
            'administrator_id' => $other->id,
        ]);

        $this->actingAs($admin)->put("/admin/users/{$other->id}", [
            'name' => $other->name,
            'email' => $other->email,
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('administrator', ['id' => $other->id]);
        $this->assertNull(
            DB::table('media')->where('url', 'https://example.com/moderated-media.png')->value('administrator_id')
        );
    }

    /**
     * Activating a banned account without credentials requires a new password.
     */
    public function test_activating_a_banned_account_without_credentials_requires_a_password(): void
    {
        $bannedId = DB::table('users')->insertGetId([
            'name' => 'No Password',
            'email' => 'no.password@example.com',
            'status' => 'banned',
            'password_hash' => null,
        ]);

        $this->actingAs($this->admin())->put("/admin/users/{$bannedId}", [
            'name' => 'No Password',
            'email' => 'no.password@example.com',
            'status' => 'active',
        ])->assertSessionHasErrors('password');

        $this->assertSame('banned', User::findOrFail($bannedId)->status);
    }

    /**
     * Update validation keeps the account table consistent.
     */
    public function test_update_validates_input(): void
    {
        $user = $this->backer();

        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", [
            'name' => '',
            'email' => 'not-an-email',
            'status' => 'nope',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'status', 'password']);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@diceandpixel.pt')->firstOrFail();
    }

    private function backer(): User
    {
        return User::where('email', 'backer@diceandpixel.pt')->firstOrFail();
    }

    private function createAdministrator(string $email): User
    {
        $user = User::create([
            'name' => 'Extra Admin',
            'email' => $email,
            'password_hash' => 'password123',
            'status' => 'active',
        ]);

        DB::table('administrator')->insert([
            'id' => $user->id,
            'permissions' => 'full',
        ]);

        return $user;
    }
}
