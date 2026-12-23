<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US40LogoutTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R103 (USR): signing out ends the session and returns the user to the
     * sign-in page, where the private navigation entries are gone.
     */
    public function test_authenticated_user_can_sign_out(): void
    {
        $user = User::where('email', 'backer@diceandpixel.pt')->firstOrFail();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        // The session is really gone: a protected page asks for credentials.
        $this->get('/users/'.$user->id.'/contributions')
            ->assertRedirect(route('login'));
    }

    /**
     * R103: logout is a POST, so a plain link or a prefetched GET cannot sign
     * the user out (CSRF protection).
     */
    public function test_logout_is_not_available_with_get(): void
    {
        $user = User::where('email', 'backer@diceandpixel.pt')->firstOrFail();

        $this->actingAs($user)
            ->get('/logout')
            ->assertStatus(405);

        $this->assertAuthenticated();
    }

    /**
     * R103: a guest that posts the logout route does not get an error page.
     */
    public function test_guest_can_post_logout_without_an_error(): void
    {
        $this->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * R103: after signing out, the user can sign in again with the same
     * credentials, so logout does not invalidate the account.
     */
    public function test_user_can_sign_in_again_after_signing_out(): void
    {
        $user = User::where('email', 'backer@diceandpixel.pt')->firstOrFail();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'backer@diceandpixel.pt',
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }
}
