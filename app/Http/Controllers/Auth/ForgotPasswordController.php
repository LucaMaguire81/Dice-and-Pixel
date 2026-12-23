<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /**
     * Show the form used to request a password reset link.
     */
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the given e-mail address.
     *
     * The response is intentionally identical whether or not the e-mail
     * belongs to a registered account, so visitors cannot use this form to
     * discover which addresses have an account.
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH],
        ]);

        Password::sendResetLink(
            $request->only('email'),
            function (User $user, string $token): string {
                $resetUrl = url(route('password.reset', [
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ], false));

                Mail::to($user->getEmailForPasswordReset())
                    ->send(new ResetPasswordMail($resetUrl));

                return Password::RESET_LINK_SENT;
            }
        );

        return back()->with(
            'status',
            'If an account exists for that e-mail address, we have sent a password reset link.'
        );
    }
}
