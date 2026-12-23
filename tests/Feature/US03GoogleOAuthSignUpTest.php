<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class US03GoogleOAuthSignUpTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US03 (PUB): the registration page offers Google sign-up next to the form.
     */
    public function test_registration_page_offers_google_sign_up(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('Sign up with Google');
        $response->assertSee(route('auth.google.redirect'), false);
        $response->assertSee('no password to remember');
    }

    /**
     * US03: the redirect endpoint sends the visitor to Google with the
     * configured client, callback and scopes. Building the URL needs no network.
     */
    public function test_redirect_endpoint_sends_the_visitor_to_google(): void
    {
        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString('client_id='.config('services.google.client_id'), $location);
        $this->assertStringContainsString(urlencode((string) config('services.google.redirect')), $location);
        $this->assertStringContainsString('scope=openid', $location);
        $this->assertStringContainsString('state=', $location);
    }

    /**
     * US03: a verified Google profile with no matching account creates an
     * account with no password, and signs the visitor in.
     */
    public function test_callback_creates_an_account_from_the_google_profile(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-9001',
            'name' => 'Nova Backer',
            'email' => 'nova.backer@example.com',
            'avatar' => 'https://example.com/nova.png',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'nova.backer@example.com')->firstOrFail();

        $this->assertSame('google-9001', $user->google_id);
        $this->assertNull($user->password_hash);
        $this->assertSame('active', $user->status);
        $this->assertSame('Nova Backer', $user->name);
        $this->assertSame('https://example.com/nova.png', $user->photo);
        $this->assertSame($user->id, auth()->id());
    }

    /**
     * US03: Google must confirm the e-mail address. An unverified address never
     * creates an account, which keeps someone from claiming a stranger's mail.
     */
    public function test_callback_rejects_an_unverified_google_email(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-9002',
            'name' => 'Unverified Person',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['google_id' => 'google-9002']);
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    /**
     * US03: a visitor who comes back through Google has their identity matched
     * by google_id, so the same account is reused instead of a second one.
     */
    public function test_callback_signs_in_an_account_already_linked_to_the_google_identity(): void
    {
        $linked = User::create([
            'name' => 'Returning Backer',
            'email' => 'returning.backer@example.com',
            'google_id' => 'google-9004',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9004',
            'name' => 'Returning Backer',
            'email' => 'returning.backer@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($linked);
        $this->assertSame(1, User::query()->where('google_id', 'google-9004')->count());
    }

    /**
     * US03 never bypasses US07: a suspended account cannot authenticate through
     * Google either.
     */
    public function test_callback_refuses_a_suspended_account(): void
    {
        $suspended = User::create([
            'name' => 'Suspended Backer',
            'email' => 'suspended.backer@example.com',
            'google_id' => 'google-9005',
            'status' => 'suspended',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-9005',
            'name' => 'Suspended Backer',
            'email' => 'suspended.backer@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('suspended', $suspended->fresh()->status);
    }

    /**
     * US03: very long Google display names are capped at the profile limit
     * instead of breaking the users.name contract.
     */
    public function test_callback_truncates_a_long_google_name(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-9006',
            'name' => str_repeat('A', User::MAX_NAME_LENGTH + 40),
            'email' => 'long.name@example.com',
        ]);

        $this->get('/auth/google/callback');

        $user = User::query()->where('email', 'long.name@example.com')->firstOrFail();
        $this->assertSame(User::MAX_NAME_LENGTH, mb_strlen($user->name));
    }

    /**
     * US03: without a configured client the button degrades to a message
     * instead of a 500 error.
     */
    public function test_redirect_endpoint_degrades_when_google_is_not_configured(): void
    {
        config()->set('services.google.client_id', null);

        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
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
