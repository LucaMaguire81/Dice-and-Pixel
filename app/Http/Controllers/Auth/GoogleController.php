<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * US03 (PUB): sign up through the Google OAuth API.
 * US04 (PUB): sign in through the Google OAuth API.
 *
 * The visitor is sent to Google, comes back with an authorization code, and is
 * either signed into the account already linked to that Google identity, linked
 * to the password account that owns the verified e-mail, or given a new account
 * built from the Google name, e-mail and profile picture. Google accounts have
 * no password, which the A6 schema already allows: the users table accepts a row
 * whose only credential is a google_id (plus a check constraint tying the two
 * credential columns together).
 */
class GoogleController extends Controller
{
    /**
     * Send the visitor to the Google consent screen.
     */
    public function redirect(): SymfonyRedirectResponse|RedirectResponse
    {
        if (! $this->isConfigured()) {
            return $this->configurationError();
        }

        try {
            return Socialite::driver('google')
                ->scopes(['openid', 'email', 'profile'])
                ->with(['prompt' => 'select_account'])
                ->redirect();
        } catch (Throwable $exception) {
            Log::error('Unable to start the Google OAuth flow.', ['exception' => $exception]);

            return $this->flowError();
        }
    }

    /**
     * Handle Google's callback and create the account.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return $this->configurationError();
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            // The state parameter did not match the session: the flow was
            // started in another browser or the session expired.
            Log::warning('Google OAuth state mismatch.', ['exception' => $exception]);

            return redirect()->route('register')->withErrors([
                'email' => 'Your Google sign-up session expired. Please try again.',
            ]);
        } catch (Throwable $exception) {
            Log::error('Google OAuth callback failed.', ['exception' => $exception]);

            return $this->flowError();
        }

        $googleId = (string) $googleUser->getId();
        $email = $googleUser->getEmail();

        if (! $email || mb_strlen($email) > User::MAX_EMAIL_LENGTH) {
            return redirect()->route('register')->withErrors([
                'email' => 'Google did not share a usable e-mail address, so the account was not created.',
            ]);
        }

        if (! $this->emailWasVerified($googleUser)) {
            return redirect()->route('register')->withErrors([
                'email' => 'Google did not confirm this e-mail address, so the account was not created.',
            ]);
        }

        // An account already linked to this Google identity is a returning
        // user; signing them in keeps the page they came from usable.
        $linked = User::query()->where('google_id', $googleId)->first();

        if ($linked) {
            return $this->signIn($linked, $request);
        }

        // US04: the same person may already hold a password account. The
        // e-mail is trustworthy here because Google verified it above, so the
        // identity is linked to that row instead of creating a second account.
        $existing = $this->accountWithEmail($email);

        if ($existing instanceof User) {
            return $this->linkAndSignIn($existing, $googleId, $googleUser, $request);
        }

        $user = User::create([
            'name' => $this->displayName($googleUser, $email),
            'email' => $email,
            'photo' => $googleUser->getAvatar(),
            'google_id' => $googleId,
        ]);

        return $this->signIn($user, $request, 'Your Google account is ready. Welcome to Dice & Pixel!');
    }

    /**
     * Whether the OAuth client was configured for this environment.
     */
    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    /**
     * Google exposes email_verified as a string or boolean depending on the
     * endpoint, so accept both.
     */
    private function emailWasVerified(GoogleUser $googleUser): bool
    {
        $raw = $googleUser->getRaw();

        return filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Case-insensitive lookup, because the A6 unique constraint on users.email
     * is case-sensitive.
     */
    private function accountWithEmail(string $email): ?User
    {
        return User::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower($email)])
            ->first();
    }

    /**
     * Google names are optional and capped by the profile form at
     * User::MAX_NAME_LENGTH.
     */
    private function displayName(GoogleUser $googleUser, string $email): string
    {
        $name = trim((string) $googleUser->getName());

        if ($name === '') {
            $name = strstr($email, '@', true) ?: $email;
        }

        return mb_substr($name, 0, User::MAX_NAME_LENGTH);
    }

    /**
     * US04: attach the Google identity to a password account and sign in.
     *
     * The row keeps its password, so the person can use either method from
     * then on. A refused sign-in (suspended account, foreign Google identity)
     * leaves the row untouched.
     */
    private function linkAndSignIn(User $user, string $googleId, GoogleUser $googleUser, Request $request): RedirectResponse
    {
        // US07 wins over linking: a suspended or banned account is never signed
        // in through Google either.
        if (($user->status ?? 'active') !== 'active') {
            return $this->signIn($user, $request);
        }

        // One Google identity per account. Replacing it here would silently
        // hand the account to whoever controls that other Google address.
        if ($user->google_id !== null && $user->google_id !== $googleId) {
            Log::warning('Google sign-in refused: the account is linked to another Google identity.', [
                'user_id' => $user->id,
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'This account is already linked to a different Google account.',
            ]);
        }

        $user->google_id = $googleId;

        // Only borrow the Google picture when the profile has none, so an
        // uploaded photo is never overwritten.
        if (! $user->photo && ($avatar = $googleUser->getAvatar())) {
            $user->photo = $avatar;
        }

        $user->save();

        return $this->signIn($user, $request, 'Your Google account is linked. You can sign in with Google as well.');
    }

    /**
     * Log the user in, but never bypass the US07 rule that suspended and
     * banned accounts cannot authenticate.
     */
    private function signIn(User $user, Request $request, ?string $success = null): RedirectResponse
    {
        if (($user->status ?? 'active') !== 'active') {
            $message = $user->status === 'banned'
                ? 'This account is banned. Please submit an appeal to request that it be unblocked.'
                : 'This account is suspended. Please submit an appeal to request that it be unblocked.';

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        Auth::login($user, true);

        // Regenerate the session ID to prevent session fixation attacks.
        $request->session()->regenerate();

        $response = redirect()->intended(route('home'));

        return $success === null ? $response : $response->withSuccess($success);
    }

    private function configurationError(): RedirectResponse
    {
        Log::error('Google OAuth is not configured: services.google is missing a client id, secret or redirect URI.');

        return redirect()->route('register')->withErrors([
            'email' => 'Google sign-up is not available right now. Create an account with the form below.',
        ]);
    }

    private function flowError(): RedirectResponse
    {
        return redirect()->route('register')->withErrors([
            'email' => 'We could not complete the Google sign-up. Please try again or use the form below.',
        ]);
    }
}
