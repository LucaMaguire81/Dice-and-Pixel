<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class US02SignUpTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R102 (PUB): a guest can open the registration form with the four fields
     * that the account needs.
     */
    public function test_guest_can_see_the_registration_form(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Create your account');
        $response->assertSee('E-mail address');
        $response->assertSee('Confirm password');
    }

    /**
     * R102 (PUB): a valid submission creates the account, stores a hash (never
     * the password) and signs the new user in.
     */
    public function test_valid_registration_creates_the_account_and_signs_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Backer',
            'email' => 'new.backer@diceandpixel.pt',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'new.backer@diceandpixel.pt')->firstOrFail();
        $this->assertSame('New Backer', $user->name);
        $this->assertNotSame('secret-pass-123', $user->password_hash);
        $this->assertTrue(Hash::check('secret-pass-123', $user->password_hash));
        $this->assertAuthenticatedAs($user);
    }

    /**
     * R102: the e-mail is unique, so a second account with the same address is
     * rejected and no duplicate row is created.
     */
    public function test_registration_rejects_a_duplicate_email(): void
    {
        $before = User::count();

        $this->from('/register')->post('/register', [
            'name' => 'Copy Cat',
            'email' => 'backer@diceandpixel.pt',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
        ])->assertSessionHasErrors('email');

        $this->assertSame($before, User::count());
        $this->assertGuest();
    }

    /**
     * R102: the password must be confirmed and have at least eight characters.
     */
    public function test_registration_validates_the_password(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Short Password',
            'email' => 'short@diceandpixel.pt',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');

        $this->from('/register')->post('/register', [
            'name' => 'No Confirmation',
            'email' => 'mismatch@diceandpixel.pt',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'different-pass',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertNull(User::where('email', 'short@diceandpixel.pt')->first());
        $this->assertNull(User::where('email', 'mismatch@diceandpixel.pt')->first());
    }

    /**
     * R102: the name and the e-mail are required and validated on the server.
     */
    public function test_registration_validates_the_identity_fields(): void
    {
        $this->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
        ])->assertSessionHasErrors(['name', 'email']);

        $this->assertGuest();
    }
}
