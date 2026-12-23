<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

use Illuminate\View\View;

use App\Models\User;
use App\Support\FormGuidance;

class RegisterController extends Controller
{
    /**
     * Show the user registration form.
     */
    public function showRegistrationForm(): View
    {
        // Render the registration view.
        return view('auth.register');
    }

    /**
     * Handle a new user registration request.
     *
     * This method:
     * - Validates the registration input data.
     * - Creates a new user with a hashed password.
     * - Logs the user in automatically after registration.
     * - Regenerates the session to prevent fixation attacks.
     * - Redirects the user to the home page with a success message.
     */
    public function register(Request $request)
    {
        // Validate registration input.
        $request->validate([
            'name' => ['required', 'string', 'max:'.User::MAX_NAME_LENGTH],
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH, 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'max:'.User::MAX_PASSWORD_LENGTH, 'confirmed'],
        ], FormGuidance::messages(), FormGuidance::attributes());

        // Create the new user (the A6 schema stores the hash in password_hash).
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password)
        ]);

        // Attempt login for the newly registered user.
        $credentials = $request->only('email', 'password');
        Auth::attempt($credentials);

        // Regenerate session for security (protection against session fixation).
        $request->session()->regenerate();

        // Redirect to the home page with a success message.
        return redirect()->route('home')
            ->withSuccess('You have successfully registered & logged in!');
    }
}
