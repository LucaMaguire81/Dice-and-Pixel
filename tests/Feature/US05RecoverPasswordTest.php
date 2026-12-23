<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class US05RecoverPasswordTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * US05: guests can request a password reset from the forgot-password page.
     */
    public function test_guest_can_view_forgot_password_form(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Forgot your password?');
        $response->assertSee('Send reset link');
    }

    /**
     * US05: the reset form is reachable from the e-mailed link and keeps the
     * token and e-mail address in the form.
     */
    public function test_guest_can_view_reset_password_form(): void
    {
        $response = $this->get('/reset-password/example-token?email=backer@diceandpixel.pt');

        $response->assertStatus(200);
        $response->assertSee('Reset password');
        $response->assertSee('backer@diceandpixel.pt');
        $response->assertSee('Confirm password');
        $response->assertSee('example-token', false);
    }

    /**
     * US05: a reset link is sent only when the e-mail belongs to an account,
     * and the token is stored in the database.
     */
    public function test_reset_link_is_sent_for_existing_account(): void
    {
        Mail::fake();

        $user = User::findOrFail(4);

        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && str_contains($mail->resetUrl, '/reset-password/');
        });
    }

    /**
     * US05: an unknown e-mail receives the same generic response and no reset
     * e-mail, preventing account enumeration.
     */
    public function test_unknown_email_receives_generic_response_without_sending_mail(): void
    {
        Mail::fake();

        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'missing-user@diceandpixel.pt',
        ]);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHas(
            'status',
            'If an account exists for that e-mail address, we have sent a password reset link.'
        );

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'missing-user@diceandpixel.pt',
        ]);

        Mail::assertNothingSent();
    }

    /**
     * US05: the forgot-password form validates the e-mail field.
     */
    public function test_forgot_password_requires_a_valid_email(): void
    {
        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHasErrors('email');
    }

    /**
     * US05: a valid token resets the password in the password_hash column,
     * rotates the remember token, and consumes the reset token.
     */
    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::findOrFail(4);
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        $this->assertTrue(Hash::check('password123', $user->password_hash));

        $token = Password::broker()->createToken($user);

        $response = $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status', 'Your password has been reset.');

        $user->refresh();

        $this->assertTrue(Hash::check('new-password-123', $user->password_hash));
        $this->assertFalse(Hash::check('password123', $user->password_hash));
        $this->assertNotSame('old-remember-token', $user->remember_token);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);
    }

    /**
     * US05: after a reset the old password no longer authenticates, while the
     * new password does.
     */
    public function test_old_password_no_longer_works_and_new_password_authenticates(): void
    {
        $user = User::findOrFail(4);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/login');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'new-password-123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user->fresh());
    }

    /**
     * US05: resetting the password logs out the session that performed the
     * reset, so a previously authenticated session cannot keep access.
     */
    public function test_password_reset_invalidates_the_current_session(): void
    {
        $user = User::findOrFail(4);
        $token = Password::broker()->createToken($user);

        $this->actingAs($user)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/login');

        $this->assertGuest();
    }

    /**
     * US05: an invalid token is rejected and the stored password is unchanged.
     */
    public function test_invalid_token_is_rejected(): void
    {
        $user = User::findOrFail(4);

        $response = $this->from('/reset-password/invalid-token')->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect('/reset-password/invalid-token');
        $response->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password_hash));
    }

    /**
     * US05: a token older than the configured 60-minute lifetime is rejected.
     */
    public function test_expired_token_is_rejected(): void
    {
        $user = User::findOrFail(4);
        $token = Password::broker()->createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $response = $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect('/reset-password/'.$token);
        $response->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password_hash));
    }

    /**
     * US05: the reset form rejects mismatched or too-short passwords.
     */
    public function test_reset_password_validates_new_password(): void
    {
        $user = User::findOrFail(4);
        $token = Password::broker()->createToken($user);

        $response = $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect('/reset-password/'.$token);
        $response->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password_hash));
    }
}
