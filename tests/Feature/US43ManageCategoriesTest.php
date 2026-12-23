<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US43ManageCategoriesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset the richer demo dataset so every test starts from the same
        // state as the rest of the admin feature tests.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));
    }

    /**
     * US43: guests are redirected to login for every category management route.
     */
    public function test_guest_is_redirected_from_category_management(): void
    {
        $this->get('/admin/categories')->assertStatus(302)->assertRedirect('/login');
        $this->get('/admin/categories/create')->assertStatus(302)->assertRedirect('/login');
        $this->post('/admin/categories', ['name' => 'Esports'])->assertStatus(302)->assertRedirect('/login');
        $this->get('/admin/categories/1/edit')->assertStatus(302)->assertRedirect('/login');
        $this->put('/admin/categories/1', ['name' => 'Renamed'])->assertStatus(302)->assertRedirect('/login');
        $this->delete('/admin/categories/1')->assertStatus(302)->assertRedirect('/login');
    }

    /**
     * US43: authenticated non-administrators receive 403 for category management.
     */
    public function test_non_admin_cannot_manage_categories(): void
    {
        $nonAdmin = User::findOrFail(2);

        $this->assertFalse($nonAdmin->isAdmin());

        $this->actingAs($nonAdmin)->get('/admin/categories')->assertStatus(403);
        $this->actingAs($nonAdmin)->get('/admin/categories/create')->assertStatus(403);
        $this->actingAs($nonAdmin)
            ->post('/admin/categories', ['name' => 'Hijacked'])
            ->assertStatus(403);
        $this->actingAs($nonAdmin)->get('/admin/categories/1/edit')->assertStatus(403);
        $this->actingAs($nonAdmin)
            ->put('/admin/categories/1', ['name' => 'Hijacked'])
            ->assertStatus(403);
        $this->actingAs($nonAdmin)->delete('/admin/categories/1')->assertStatus(403);

        $this->assertDatabaseHas('category', ['id' => 1, 'name' => 'Video Game']);
    }

    /**
     * US43: an administrator can list, create and edit categories.
     */
    public function test_admin_can_list_create_and_edit_categories(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertStatus(200)
            ->assertSee('Manage categories')
            ->assertSee('Video Game')
            ->assertSee('Board Game');

        $this->actingAs($admin)
            ->get('/admin/categories/create')
            ->assertStatus(200)
            ->assertSee('New category');

        $storeResponse = $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Esports',
            'description' => 'Competitive gaming events.',
        ]);

        $storeResponse->assertStatus(302);
        $storeResponse->assertRedirect('/admin/categories');
        $storeResponse->assertSessionHasNoErrors();

        $category = Category::where('name', 'Esports')->firstOrFail();
        $this->assertSame('Competitive gaming events.', $category->description);
        $this->assertSame($admin->id, $category->administrator_id);

        $this->actingAs($admin)
            ->get("/admin/categories/{$category->id}/edit")
            ->assertStatus(200)
            ->assertSee('Esports')
            ->assertSee('Competitive gaming events.');

        $updateResponse = $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name' => 'Esports and Events',
            'description' => 'Competitive gaming and live events.',
        ]);

        $updateResponse->assertStatus(302);
        $updateResponse->assertRedirect('/admin/categories');
        $updateResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('category', [
            'id' => $category->id,
            'name' => 'Esports and Events',
            'description' => 'Competitive gaming and live events.',
            'administrator_id' => $admin->id,
        ]);
    }

    /**
     * US43: an administrator can delete a category that no campaign uses.
     */
    public function test_admin_can_delete_an_unused_category(): void
    {
        $admin = User::findOrFail(1);

        $category = Category::create([
            'name' => 'Temporary Category',
            'description' => 'Only exists for this test.',
            'administrator_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete("/admin/categories/{$category->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/admin/categories');
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('category', ['id' => $category->id]);
    }

    /**
     * US43: a category still referenced by campaigns cannot be deleted, and the
     * campaigns are never cascade-deleted.
     */
    public function test_category_with_campaigns_cannot_be_deleted(): void
    {
        $admin = User::findOrFail(1);

        $campaignCountBefore = DB::table('campaign')->count();

        $response = $this->actingAs($admin)->delete('/admin/categories/1');

        $response->assertStatus(302);
        $response->assertRedirect('/admin/categories');
        $response->assertSessionHasErrors('category');

        $this->assertDatabaseHas('category', ['id' => 1, 'name' => 'Video Game']);
        $this->assertDatabaseHas('campaign', ['id' => 1, 'category_id' => 1]);
        $this->assertSame($campaignCountBefore, DB::table('campaign')->count());
    }

    /**
     * US43: the category name is required and must be unique.
     */
    public function test_category_name_is_required_and_unique(): void
    {
        $admin = User::findOrFail(1);
        $categoryCount = DB::table('category')->count();

        $missingName = $this->actingAs($admin)->post('/admin/categories', [
            'name' => '',
            'description' => 'No name supplied.',
        ]);
        $missingName->assertSessionHasErrors(['name']);

        $duplicateName = $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Video Game',
            'description' => 'Duplicate of an existing category.',
        ]);
        $duplicateName->assertSessionHasErrors(['name']);

        $this->assertSame($categoryCount, DB::table('category')->count());

        // Uniqueness also applies when editing, but the category may keep its own name.
        $this->actingAs($admin)
            ->put('/admin/categories/2', ['name' => 'Video Game'])
            ->assertSessionHasErrors(['name']);

        $this->actingAs($admin)
            ->put('/admin/categories/2', ['name' => 'Board Game'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('category', ['id' => 2, 'name' => 'Board Game']);
    }

    /**
     * US43: the acting administrator is recorded when a category is created.
     */
    public function test_acting_administrator_is_recorded(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => 'Recorded Category'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('category', [
            'name' => 'Recorded Category',
            'administrator_id' => $admin->id,
        ]);
    }
}
