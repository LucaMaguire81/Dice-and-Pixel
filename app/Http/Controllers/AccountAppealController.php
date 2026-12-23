<?php

namespace App\Http\Controllers;

use App\Models\AccountAppeal;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * US07: public appeal form for suspended or banned accounts.
 */
class AccountAppealController extends Controller
{
    /**
     * The same wording is used for every submission so the form never reveals
     * whether an e-mail belongs to an existing account or whether it is eligible.
     */
    public const GENERIC_SUCCESS_MESSAGE = 'Thank you. If the e-mail belongs to a suspended or banned account, your appeal has been submitted for review.';

    /** Statuses that may submit an appeal. */
    private const APPEALABLE_STATUSES = ['suspended', 'banned'];

    /**
     * Show the public appeal form, available without logging in.
     */
    public function create(): View
    {
        return view('pages.appeals.create');
    }

    /**
     * Accept an appeal request without disclosing account existence.
     *
     * Only suspended or banned users are stored, and at most one pending
     * appeal is kept per user. Every syntactically valid submission receives
     * the same generic confirmation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH],
            'message' => ['required', 'string', 'min:10', 'max:'.AccountAppeal::MAX_MESSAGE_LENGTH],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->first();

        if ($this->canAppeal($user) && ! $this->hasPendingAppeal($user)) {
            try {
                AccountAppeal::create([
                    'user_id' => $user->id,
                    'message' => trim($validated['message']),
                    'status' => 'pending',
                ]);
            } catch (UniqueConstraintViolationException) {
                // A concurrent request already created the pending appeal.
                // The unique partial index keeps the invariant; still show the
                // generic confirmation instead of leaking the duplicate.
            }
        }

        return redirect()
            ->route('appeals.create')
            ->withSuccess(self::GENERIC_SUCCESS_MESSAGE);
    }

    /**
     * Whether the account exists and is currently suspended or banned.
     */
    private function canAppeal(?User $user): bool
    {
        return $user !== null
            && in_array($user->status, self::APPEALABLE_STATUSES, true);
    }

    /**
     * Whether the user already has an appeal awaiting an administrator decision.
     */
    private function hasPendingAppeal(User $user): bool
    {
        return DB::table('account_appeal')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();
    }
}
