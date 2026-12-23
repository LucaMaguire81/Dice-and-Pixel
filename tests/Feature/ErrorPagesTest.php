<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_404_renders_custom_error_page(): void
    {
        $response = $this->get('/this-route-does-not-exist-a9');

        $response->assertNotFound()
            ->assertSee('Error 404')
            ->assertSee('Page not found');
    }

    public function test_403_renders_custom_error_page(): void
    {
        $otherUser = User::findOrFail(4);

        $response = $this->actingAs($otherUser)->get('/users/2/edit');

        $response->assertForbidden()
            ->assertSee('Error 403')
            ->assertSee('Access denied');
    }

    public function test_419_and_500_custom_error_views_render_cleanly(): void
    {
        $html419 = view('errors.419')->render();
        $this->assertStringContainsString('Error 419', $html419);
        $this->assertStringContainsString('Session expired', $html419);

        $html500 = view('errors.500')->render();
        $this->assertStringContainsString('Error 500', $html500);
        $this->assertStringContainsString('Something went wrong', $html500);
    }

    public function test_419_custom_error_page_is_served_for_a_post_without_csrf_token(): void
    {
        // CSRF verification is bypassed while the app runs in the testing
        // environment, so simulate a real request instead (see US44).
        $this->app['env'] = 'production';

        $user = User::findOrFail(2);

        $this->actingAs($user)
            ->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'Should not be saved'])
            ->assertStatus(419)
            ->assertSee('Error 419')
            ->assertSee('Session expired');

        $this->assertSame('creator1@diceandpixel.pt', $user->refresh()->email);
        $this->assertSame('Creator One', $user->name);
    }

    public function test_500_custom_error_page_is_served_and_hides_exception_details(): void
    {
        Route::get('/a9-temporary-failure', function (): void {
            throw new RuntimeException('SQLSTATE[42P01]: relation "secret_table" does not exist');
        });

        $this->app['env'] = 'production';
        config(['app.debug' => false]);

        $this->get('/a9-temporary-failure')
            ->assertStatus(500)
            ->assertSee('Error 500')
            ->assertSee('Something went wrong')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('secret_table');
    }
}
