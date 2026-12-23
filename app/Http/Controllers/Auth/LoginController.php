<?php
 
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\FormGuidance;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{

    /**
     * Show the login form.
     *
     * If the user is already authenticated, redirect them
     * to the home page instead of showing the form.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        } else {
            return view('auth.login');
        }
    }

    /**
     * Process an authentication attempt.
     *
     * Validates the incoming request, checks the provided
     * credentials, and logs the user in if successful.
     * The session is regenerated to protect against session fixation.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        // Validate the request data.
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH],
            'password' => ['required', 'string', 'max:'.User::MAX_PASSWORD_LENGTH],
        ], FormGuidance::messages(), FormGuidance::attributes());
 
        // Attempt to authenticate and log in the user.
        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $user = Auth::user();

            // US07: suspended and banned accounts must not authenticate. Log the
            // session out immediately and point the person to the appeal form.
            if (($user->status ?? 'active') !== 'active') {
                $status = $user->status;

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = $status === 'banned'
                    ? 'This account is banned. Please submit an appeal to request that it be unblocked.'
                    : 'This account is suspended. Please submit an appeal to request that it be unblocked.';

                return back()->withErrors(['email' => $message])->onlyInput('email');
            }

            // Regenerate the session ID to prevent session fixation attacks.
            $request->session()->regenerate();
 
            // Redirect the user to their intended destination (default: home).
            return redirect()->intended(route('home'));
        }
 
        // Authentication failed: return back with an error message.
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }
}
