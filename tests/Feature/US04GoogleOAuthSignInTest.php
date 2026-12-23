<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class US04GoogleOAuthSignInTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US04 (PUB): the login page offers Google sign-in next to the form.
     */
    public function test_login_page_offers_google_sign_in(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Sign in with Google');
        $response->assertSee(route('auth.google.redirect'), false);
    }

    /**
     * US04: a password account that signs in with the Google address it was
     * registered with keeps its password and gains the google_id.
     */
    public function test_callback_links_a_password_account_and_signs_it_in(): void
    {
        $account = User::create([
            'name' => 'Paula Password',
            'email' => 'paula@example.com',
            'password_hash' => bcrypt('a-secret-password'),
        ]);
        $passwordHash = $account->fresh()->password_hash;

        $this->fakeGoogleUser([
            'id' => 'google-9101',
            'name' => 'Paula Password',
            'email' => 'paula@example.com',
            'avatar' => 'https://example.com/paula.png',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($account);

        $account->refresh();
        $this->assertSame('google-9101', $account->google_id);
        $this->assertSame($passwordHash, $account->password_hash);
        $this->assertSame('https://example.com/paula.png', $account->photo);
        $this->assertSame(1, User::query()->where('email', 'paula@example.com')->count());
    }

    /**
     * US04: the match survives different letter casing, so the same person does
     * not end up with a second row because Google reports the address in lower
     * case and the form kept the typed case.
     */
    public function test_callback_links_case_insensitively(): void
    {
        $account = User::create([
            'name' => 'Mixed Case',
            'email' => 'Mixed.Case@Example.com',
            'password_hash' => bcrypt('a-secret-password'),
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9102',
            'name' => 'Mixed Case',
            'email' => 'mixed.case@example.com',
        ]);

        $this->get('/auth/google/callback');

        $this->assertSame('google-9102', $account->fresh()->google_id);
        $this->assertSame(1, User::query()->whereRaw('lower(email) = ?', ['mixed.case@example.com'])->count());
    }

    /**
     * US04: signing in again reuses the linked row instead of linking twice.
     */
    public function test_callback_signs_in_a_linked_account_without_relinking(): void
    {
        $account = User::create([
            'name' => 'Returning Linked',
            'email' => 'returning.linked@example.com',
            'password_hash' => bcrypt('a-secret-password'),
            'google_id' => 'google-9103',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9103',
            'name' => 'Returning Linked',
            'email' => 'returning.linked@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($account);
        $this->assertSame('google-9103', $account->fresh()->google_id);
    }

    /**
     * US04: an account already tied to another Google identity is never handed
     * over to a different one, even when the e-mail matches.
     */
    public function test_callback_refuses_a_second_google_identity_for_the_same_account(): void
    {
        $account = User::create([
            'name' => 'Taken Identity',
            'email' => 'taken@example.com',
            'google_id' => 'google-original',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-impostor',
            'name' => 'Taken Identity',
            'email' => 'taken@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('google-original', $account->fresh()->google_id);
    }

    /**
     * US04 never bypasses US07: a suspended account is not signed in and is not
     * linked either.
     */
    public function test_callback_refuses_to_link_a_suspended_account(): void
    {
        $suspended = User::create([
            'name' => 'Suspended Person',
            'email' => 'suspended.person@example.com',
            'password_hash' => bcrypt('a-secret-password'),
            'status' => 'suspended',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9104',
            'name' => 'Suspended Person',
            'email' => 'suspended.person@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull($suspended->fresh()->google_id);
    }

    /**
     * US04 keeps the US03 sign-up path: an unknown verified address still gets
     * a fresh passwordless account.
     */
    public function test_callback_still_creates_an_account_for_an_unknown_address(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-9105',
            'name' => 'Fresh Face',
            'email' => 'fresh.face@example.com',
        ]);

        $this->get('/auth/google/callback');

        $user = User::query()->where('email', 'fresh.face@example.com')->firstOrFail();
        $this->assertSame('google-9105', $user->google_id);
        $this->assertNull($user->password_hash);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * US04: the linked account keeps its own uploaded photo.
     */
    public function test_linking_does_not_overwrite_an_uploaded_photo(): void
    {
        $account = User::create([
            'name' => 'Has Photo',
            'email' => 'has.photo@example.com',
            'password_hash' => bcrypt('a-secret-password'),
            'photo' => 'profiles/has-photo.png',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9106',
            'name' => 'Has Photo',
            'email' => 'has.photo@example.com',
            'avatar' => 'https://example.com/google-photo.png',
        ]);

        $this->get('/auth/google/callback');

        $this->assertSame('profiles/has-photo.png', $account->fresh()->photo);
    }

    /**
     * US04: password sign-in still works after linking.
     */
    public function test_linked_account_can_still_sign_in_with_its_password(): void
    {
        $account = User::create([
            'name' => 'Either Way',
            'email' => 'either.way@example.com',
            'password_hash' => bcrypt('a-secret-password'),
            'google_id' => 'google-9107',
        ]);

        $response = $this->post('/login', [
            'email' => 'either.way@example.com',
            'password' => 'a-secret-password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($account);
    }

    /**
     * Mock the Socialite Google driver so the callback can be exercised
     * without contacting Google.
     *
     * @param  array{id: string, name: string, email: string, avatar?: string|null, email_verified?: bool}  $attributes
     */
    private function fakeGoogleUser(array $attributes): void
    {
        $googleUser = (new GoogleUser)->map([
            'id' => $attributes['id'],
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'avatar' => $attributes['avatar'] ?? null,
        ])->setRaw([
            'email_verified' => $attributes['email_verified'] ?? true,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
