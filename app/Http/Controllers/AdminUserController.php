<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Administer user accounts: search, view, create, edit, block, unblock and delete.
 *
 * Every route in this area is protected by the `auth` and `admin`
 * middleware, so only active administrators reach these actions.
 */
class AdminUserController extends Controller
{
    /** Account statuses accepted by the A6 `user_status` enum. */
    private const STATUSES = ['active', 'suspended', 'banned'];

    /** Role filters offered by the account listing. */
    private const ROLES = ['admin', 'user'];

    /**
     * Search and list user accounts by keyword, status and role.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $rawStatus = (string) $request->query('status', '');
        $status = in_array($rawStatus, self::STATUSES, true) ? $rawStatus : null;

        $rawRole = (string) $request->query('role', '');
        $role = in_array($rawRole, self::ROLES, true) ? $rawRole : null;

        $adminIds = DB::table('administrator')->select('id');

        $users = User::query()
            ->select('users.*')
            ->addSelect(['is_admin' => DB::table('administrator')
                ->selectRaw('1')
                ->whereColumn('administrator.id', 'users.id')
                ->limit(1)])
            ->when($q !== '', function ($query) use ($q): void {
                $pattern = '%'.addcslashes($q, '%_\\').'%';

                $query->where(function ($inner) use ($pattern): void {
                    $inner->where('users.name', 'ILIKE', $pattern)
                        ->orWhere('users.email', 'ILIKE', $pattern);
                });
            })
            ->when($status !== null, fn ($query) => $query->where('users.status', $status))
            ->when($role === 'admin', fn ($query) => $query->whereIn('users.id', $adminIds))
            ->when($role === 'user', fn ($query) => $query->whereNotIn('users.id', $adminIds))
            ->withCount(['campaigns', 'contributions'])
            ->orderByDesc('users.created_at')
            ->orderByDesc('users.id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.users.index', [
            'users' => $users,
            'q' => $q,
            'selectedStatus' => $status,
            'selectedRole' => $role,
            'statuses' => self::STATUSES,
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Show a single account with its activity counters.
     */
    public function show(User $user): View
    {
        return view('pages.admin.users.show', [
            'user' => $user,
            'isAdmin' => $this->isAdministrator($user),
            'isSelf' => $user->id === Auth::id(),
            'counts' => [
                'campaigns' => $user->campaigns()->count(),
                'contributions' => $user->contributions()->count(),
                'follows' => $user->follows()->count(),
                'reports' => DB::table('report')->where('user_id', $user->id)->count(),
                'categories' => DB::table('category')->where('administrator_id', $user->id)->count(),
            ],
        ]);
    }

    /**
     * Show the form used to create a new account.
     */
    public function create(): View
    {
        return view('pages.admin.users.create', [
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Create a user account (and its administrator row when requested).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.User::MAX_NAME_LENGTH],
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH, 'unique:users,email'],
            'contact_details' => ['nullable', 'string', 'max:'.User::MAX_CONTACT_DETAILS_LENGTH],
            'status' => ['required', 'string', 'in:active,suspended,banned'],
            'password' => ['required', 'string', 'min:8', 'max:'.User::MAX_PASSWORD_LENGTH, 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $isAdmin = $request->boolean('is_admin');

        $user = DB::transaction(function () use ($validated, $isAdmin): User {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'contact_details' => $this->normaliseContact($validated['contact_details'] ?? null),
                'password_hash' => $validated['password'],
                'status' => $validated['status'],
            ]);

            if ($isAdmin) {
                DB::table('administrator')->insert([
                    'id' => $user->id,
                    'permissions' => 'full',
                ]);
            }

            return $user;
        });

        return redirect()
            ->route('admin.users.show', $user->id)
            ->withSuccess('User account created successfully.');
    }

    /**
     * Show the form used to edit an existing account.
     */
    public function edit(User $user): View
    {
        return view('pages.admin.users.edit', [
            'user' => $user,
            'isAdmin' => $this->isAdministrator($user),
            'isSelf' => $user->id === Auth::id(),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Update an account, protecting the current administrator from locking
     * themselves out and blocking role changes that would break the schema.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.User::MAX_NAME_LENGTH],
            'email' => ['required', 'email', 'max:'.User::MAX_EMAIL_LENGTH, Rule::unique('users', 'email')->ignore($user->id)],
            'contact_details' => ['nullable', 'string', 'max:'.User::MAX_CONTACT_DETAILS_LENGTH],
            'status' => ['required', 'string', 'in:active,suspended,banned'],
            'password' => ['nullable', 'string', 'min:8', 'max:'.User::MAX_PASSWORD_LENGTH, 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $isAdmin = $request->boolean('is_admin');
        $isSelf = $user->id === Auth::id();
        $currentlyAdmin = $this->isAdministrator($user);

        if ($isSelf && $validated['status'] !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'You cannot suspend or ban your own account.',
            ]);
        }

        if ($isSelf && ! $isAdmin) {
            throw ValidationException::withMessages([
                'is_admin' => 'You cannot remove your own administrator role.',
            ]);
        }

        if (! $isAdmin && $currentlyAdmin) {
            if (DB::table('administrator')->count() <= 1) {
                throw ValidationException::withMessages([
                    'is_admin' => 'At least one administrator account must remain.',
                ]);
            }

            if (DB::table('category')->where('administrator_id', $user->id)->exists()) {
                throw ValidationException::withMessages([
                    'is_admin' => 'This administrator owns categories. Reassign them before removing the administrator role.',
                ]);
            }
        }

        if (
            $validated['status'] !== 'banned'
            && ! $user->password_hash
            && ! $user->google_id
            && empty($validated['password'])
        ) {
            throw ValidationException::withMessages([
                'password' => 'A password is required before this account can be active or suspended.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $isAdmin, $currentlyAdmin): void {
            $user->name = trim($validated['name']);
            $user->email = trim($validated['email']);
            $user->contact_details = $this->normaliseContact($validated['contact_details'] ?? null);
            $user->status = $validated['status'];

            if (! empty($validated['password'])) {
                $user->password_hash = $validated['password'];
            }

            $user->save();

            if ($isAdmin && ! $currentlyAdmin) {
                DB::table('administrator')->insert([
                    'id' => $user->id,
                    'permissions' => 'full',
                ]);
            } elseif (! $isAdmin && $currentlyAdmin) {
                // Moderation media points at the administrator row. Clear the
                // attribution before removing the role so the FK does not block
                // the demotion; the media itself is preserved.
                DB::table('media')->where('administrator_id', $user->id)->update([
                    'administrator_id' => null,
                ]);

                // Appeal decisions also reference the administrator row. Keep
                // the appeal and its decision, but detach the reviewer before
                // the role is removed.
                DB::table('account_appeal')->where('reviewed_by', $user->id)->update([
                    'reviewed_by' => null,
                ]);

                DB::table('administrator')->where('id', $user->id)->delete();
            }
        });

        return redirect()
            ->route('admin.users.show', $user->id)
            ->withSuccess('User account updated successfully.');
    }

    /**
     * Block an account by suspending it.
     *
     * Administrators cannot block themselves and the last administrator cannot
     * be locked out of the administration area.
     */
    public function block(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            abort(403, 'You cannot block your own account.');
        }

        $this->ensureNotLastAdministrator($user);

        if (! $user->password_hash && ! $user->google_id) {
            return redirect()
                ->route('admin.users.show', $user->id)
                ->withErrors(['status' => 'This account has no credentials and cannot be suspended.']);
        }

        $user->status = 'suspended';
        $user->save();

        return redirect()
            ->route('admin.users.show', $user->id)
            ->withSuccess('User account blocked.');
    }

    /**
     * Unblock an account by activating it again.
     */
    public function unblock(User $user): RedirectResponse
    {
        $this->ensureNotLastAdministrator($user);

        if (! $user->password_hash && ! $user->google_id) {
            return redirect()
                ->route('admin.users.show', $user->id)
                ->withErrors(['status' => 'This account has no credentials. Set a new password before unblocking it.']);
        }

        $user->status = 'active';
        $user->save();

        return redirect()
            ->route('admin.users.show', $user->id)
            ->withSuccess('User account unblocked.');
    }

    /**
     * Delete an account by anonymising it and marking it as banned.
     *
     * Shared content (campaigns, contributions, comments, reports, follows,
     * notifications and media) is kept so that platform history stays intact.
     * Only the administrator row is removed, and only when the account does not
     * own categories and another administrator remains.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            abort(403, 'You cannot delete your own account.');
        }

        $isAdmin = $this->isAdministrator($user);

        $this->ensureNotLastAdministrator($user);

        if ($isAdmin && DB::table('category')->where('administrator_id', $user->id)->exists()) {
            return redirect()
                ->route('admin.users.show', $user->id)
                ->withErrors(['account' => 'This administrator owns categories. Reassign them before deleting the account.']);
        }

        DB::transaction(function () use ($user, $isAdmin): void {
            if ($isAdmin) {
                // Moderation media points at the administrator row, which must go first.
                DB::table('media')->where('administrator_id', $user->id)->update(['administrator_id' => null]);
                DB::table('administrator')->where('id', $user->id)->delete();
            }

            $user->forceFill([
                'name' => 'Deleted User #'.$user->id,
                'email' => $this->deletedEmail($user),
                'photo' => null,
                'contact_details' => null,
                'password_hash' => null,
                'google_id' => null,
                'status' => 'banned',
            ])->save();
        });

        return redirect()
            ->route('admin.users.index')
            ->withSuccess('User account deleted and anonymised. Shared content was preserved.');
    }

    /**
     * Prevent an action that would leave the platform without an administrator.
     */
    private function ensureNotLastAdministrator(User $user): void
    {
        if ($this->isAdministrator($user) && DB::table('administrator')->count() <= 1) {
            abort(403, 'The last administrator cannot be blocked or deleted.');
        }
    }

    /**
     * Deterministic unique address that keeps the deleted account's email
     * column valid without exposing the original identity.
     */
    private function deletedEmail(User $user): string
    {
        return 'deleted-user-'.$user->id.'@deleted.diceandpixel.local';
    }

    /**
     * Whether the user owns an `administrator` row, regardless of status.
     */
    private function isAdministrator(User $user): bool
    {
        return DB::table('administrator')->where('id', $user->id)->exists();
    }

    /**
     * Trim optional contact details and store empty input as NULL.
     */
    private function normaliseContact(?string $contact): ?string
    {
        $contact = trim((string) $contact);

        return $contact === '' ? null : $contact;
    }
}
