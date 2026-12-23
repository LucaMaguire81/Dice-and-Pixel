<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US01SignInTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R101 (PUB): a guest can open the sign-in form, which asks for the
     * credentials and offers the password recovery link.
     */
    public function test_guest_can_see_the_sign_in_form(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Welcome back');
        $response->assertSee('E-mail');
        $response->assertSee('Password');
        $response->assertSee(route('password.request'));
    }

    /**
     * R101 (PUB): a valid e-mail and password authenticate the user and send
     * them to the page they asked for (home by default).
     */
    public function test_valid_credentials_sign_the_user_in(): void
    {
        $response = $this->post('/login', [
            'email' => 'backer@diceandpixel.pt',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertSame('backer@diceandpixel.pt', auth()->user()->email);
    }

    /**
     * R101: a wrong password is reported inline and the typed e-mail is kept,
     * so the user does not have to retype everything.
     */
    public function test_invalid_credentials_are_reported_inline(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'backer@diceandpixel.pt',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $response->assertSessionHasInput('email', 'backer@diceandpixel.pt');
        $this->assertGuest();
    }

    /**
     * R101: the server validates the form even when the browser checks are
     * bypassed, so an empty or malformed request never reaches the guard.
     */
    public function test_sign_in_validates_the_request_on_the_server(): void
    {
        $this->post('/login', ['email' => 'not-an-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    /**
     * R101: an authenticated user that opens the form again is sent home
     * instead of seeing the credentials form.
     */
    public function test_authenticated_user_is_redirected_away_from_the_form(): void
    {
        $user = User::where('email', 'backer@diceandpixel.pt')->firstOrFail();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('home'));
    }
}
