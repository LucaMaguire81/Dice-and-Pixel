<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class US44ManageUsersTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests are redirected to the login page before any action runs.
     */
    public function test_guest_cannot_block_unblock_or_delete_users(): void
    {
        $this->post('/admin/users/4/block')->assertRedirect('/login');
        $this->post('/admin/users/4/unblock')->assertRedirect('/login');
        $this->delete('/admin/users/4')->assertRedirect('/login');
    }

    /**
     * Only administrators may moderate accounts.
     */
    public function test_non_admin_cannot_block_unblock_or_delete_users(): void
    {
        $backer = $this->backer();

        $this->actingAs($backer)->post('/admin/users/4/block')->assertForbidden();
        $this->actingAs($backer)->post('/admin/users/4/unblock')->assertForbidden();
        $this->actingAs($backer)->delete('/admin/users/4')->assertForbidden();

        $this->assertSame('active', $backer->refresh()->status);
    }

    /**
     * Blocking suspends an account and unblocking activates it again.
     */
    public function test_admin_can_block_and_unblock_a_user(): void
    {
        $admin = $this->admin();
        $user = $this->backer();

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/block")
            ->assertRedirect(route('admin.users.show', $user->id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('suspended', $user->refresh()->status);

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/unblock")
            ->assertRedirect(route('admin.users.show', $user->id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('active', $user->refresh()->status);
    }

    /**
     * An administrator cannot block or delete their own account.
     */
    public function test_admin_cannot_block_or_delete_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/block")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();

        $admin->refresh();
        $this->assertSame('active', $admin->status);
        $this->assertDatabaseHas('administrator', ['id' => $admin->id]);
    }

    /**
     * The only administrator cannot remove the final administrator account.
     */
    public function test_last_administrator_cannot_be_deleted(): void
    {
        $admin = $this->admin();

        $this->assertSame(1, DB::table('administrator')->count());

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);
        $this->assertDatabaseHas('administrator', ['id' => $admin->id]);
    }

    /**
     * Deleting anonymises and bans the account while preserving shared content.
     */
    public function test_delete_anonymises_user_and_preserves_shared_content(): void
    {
        $admin = $this->admin();

        $user = User::create([
            'name' => 'Reported User',
            'email' => 'reported.user@example.com',
            'photo' => 'profiles/reported.png',
            'contact_details' => 'discord: reported',
            'password_hash' => 'password123',
            'google_id' => 'google-reported-user',
            'status' => 'active',
        ]);

        $categoryId = DB::table('category')->value('id');

        $campaignId = DB::table('campaign')->insertGetId([
            'title' => 'Reported Campaign',
            'description' => 'A campaign owned by the account being deleted.',
            'goal' => 1000,
            'deadline' => now()->addDays(10),
            'status' => 'active',
            'created_at' => now(),
            'is_opening_fee_paid' => true,
            'category_id' => $categoryId,
            'user_id' => $user->id,
        ]);

        DB::table('contribution')->insert([
            'user_id' => $user->id,
            'campaign_id' => 1,
            'is_anonymous' => false,
            'is_valid' => true,
        ]);
        DB::table('comment')->insert([
            'content' => 'A comment that must survive account deletion.',
            'campaign_id' => 1,
            'user_id' => $user->id,
        ]);
        DB::table('report')->insert([
            'reason' => 'A report that must survive account deletion.',
            'campaign_id' => 1,
            'user_id' => $user->id,
        ]);
        DB::table('notification')->insert([
            'type' => 'campaignStatus',
            'user_id' => $user->id,
            'campaign_id' => 1,
        ]);
        DB::table('media')->insert([
            'url' => 'https://example.com/reported.png',
            'type' => 'image',
            'campaign_id' => $campaignId,
            'user_id' => $user->id,
        ]);
        DB::table('follow')->insert([
            'user_id' => $user->id,
            'campaign_id' => 1,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/users/{$user->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Deleted User #'.$user->id,
            'email' => 'deleted-user-'.$user->id.'@deleted.diceandpixel.local',
            'photo' => null,
            'contact_details' => null,
            'password_hash' => null,
            'google_id' => null,
            'status' => 'banned',
        ]);

        $this->assertDatabaseHas('campaign', ['id' => $campaignId, 'user_id' => $user->id]);
        $this->assertSame(1, DB::table('contribution')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('comment')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('report')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('notification')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('media')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('follow')->where('user_id', $user->id)->count());
    }

    /**
     * Deleting a removable administrator also removes the administrator row.
     */
    public function test_delete_removes_administrator_row_when_allowed(): void
    {
        $admin = $this->admin();
        $other = $this->createAdministrator('remove.me@example.com');

        $this->actingAs($admin)
            ->delete("/admin/users/{$other->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('administrator', ['id' => $other->id]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'status' => 'banned']);
    }

    /**
     * An administrator who owns categories cannot be deleted until they are reassigned.
     */
    public function test_administrator_with_categories_cannot_be_deleted(): void
    {
        $owner = $this->admin();
        $other = $this->createAdministrator('other.admin@example.com');

        $this->actingAs($other)
            ->delete("/admin/users/{$owner->id}")
            ->assertRedirect(route('admin.users.show', $owner->id))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'status' => 'active']);
        $this->assertDatabaseHas('administrator', ['id' => $owner->id]);
    }

    /**
     * An anonymised account has no credentials and cannot simply be unblocked.
     */
    public function test_deleted_account_cannot_be_unblocked_without_credentials(): void
    {
        $admin = $this->admin();
        $user = $this->backer();

        $this->actingAs($admin)->delete("/admin/users/{$user->id}")->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/unblock")
            ->assertRedirect(route('admin.users.show', $user->id))
            ->assertSessionHasErrors('status');

        $this->assertSame('banned', $user->refresh()->status);
    }

    /**
     * Search and status filters keep working after moderation.
     */
    public function test_search_and_status_filter_keep_working(): void
    {
        $admin = $this->admin();
        $user = $this->backer();

        $this->actingAs($admin)->post("/admin/users/{$user->id}/block")->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get('/admin/users?q=Backer')
            ->assertOk()
            ->assertSee('Backer')
            ->assertSee('Suspended');

        $this->actingAs($admin)
            ->get('/admin/users?q=Backer&status=suspended')
            ->assertOk()
            ->assertSee('backer@diceandpixel.pt');

        $this->actingAs($admin)
            ->get('/admin/users?q=Backer&status=active')
            ->assertOk()
            ->assertDontSee('backer@diceandpixel.pt');
    }

    /**
     * The listing, detail and edit pages expose the moderation controls.
     */
    public function test_admin_user_pages_expose_moderation_controls(): void
    {
        $admin = $this->admin();
        $user = $this->backer();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee(route('admin.users.block', $user->id), false)
            ->assertSee(route('admin.users.delete', $user->id), false);

        foreach (["/admin/users/{$user->id}", "/admin/users/{$user->id}/edit"] as $uri) {
            $this->actingAs($admin)
                ->get($uri)
                ->assertOk()
                ->assertSee('Account actions')
                ->assertSee(route('admin.users.block', $user->id), false)
                ->assertSee(route('admin.users.delete', $user->id), false);
        }

        $this->actingAs($admin)
            ->get("/admin/users/{$admin->id}")
            ->assertOk()
            ->assertDontSee(route('admin.users.block', $admin->id), false)
            ->assertDontSee('data-confirm-title="Delete user?"', false);
    }

    /**
     * Moderation actions are POST-only routes inside the CSRF-protected web group.
     */
    public function test_moderation_routes_are_post_only_and_csrf_protected(): void
    {
        $expectedMethods = [
            'admin.users.block' => ['POST'],
            'admin.users.unblock' => ['POST'],
            'admin.users.delete' => ['DELETE'],
        ];

        foreach ($expectedMethods as $name => $methods) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertSame($methods, array_values(array_diff($route->methods(), ['HEAD'])));
            // Every route in routes/web.php belongs to the web group, which
            // includes ValidateCsrfToken; the next test proves the 419 response.
            $this->assertContains('web', $route->gatherMiddleware());
        }

        $this->actingAs($this->admin())
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    /**
     * A POST without a CSRF token is rejected when CSRF verification is active.
     */
    public function test_moderation_post_without_csrf_token_is_rejected(): void
    {
        $admin = $this->admin();

        // Unit tests normally disable CSRF; simulate a real environment instead.
        $this->app['env'] = 'production';

        $this->actingAs($admin)
            ->post("/admin/users/{$admin->id}/block")
            ->assertStatus(419);

        $this->assertSame('active', $admin->refresh()->status);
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
