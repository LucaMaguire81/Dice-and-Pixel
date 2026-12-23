<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\User;
use App\Support\FormGuidance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * US29 / R106 / UI20: Show the individual user profile.
     */
    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $isOwner = Auth::id() === $user->id;

        $campaignsQuery = $user->campaigns()
            ->community()
            ->with('category')
            ->withRaised()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! $isOwner) {
            $campaignsQuery->whereIn('status', ['active', 'successful', 'unsuccessful']);
        }

        $campaigns = $campaignsQuery->get();

        if ($isOwner) {
            $recentContributions = $user->contributions()
                ->with(['campaign', 'monetaryContribution', 'nonMonetaryContribution'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
            $contributionsCount = $user->contributions()->count();

            $followedCampaigns = $user->follows()
                ->with(['campaign' => fn ($query) => $query->with('category')])
                ->orderByDesc('followed_at')
                ->limit(5)
                ->get();
            $followsCount = $user->follows()->count();
        } else {
            $recentContributions = collect();
            $contributionsCount = 0;
            $followedCampaigns = collect();
            $followsCount = 0;
        }

        $platformCampaign = Campaign::officialPlatformCampaign();
        $platformDonated = $platformCampaign
            ? $platformCampaign->donatedAmountBy($user->id, ! $isOwner)
            : 0.0;
        $platformTier = Campaign::platformPersonalMilestoneState(
            $platformDonated,
            $user->equipped_platform_tier
        );

        return view('pages.profile', [
            'profileUser' => $user,
            'isOwner' => $isOwner,
            'campaigns' => $campaigns,
            'recentContributions' => $recentContributions,
            'contributionsCount' => $contributionsCount,
            'followedCampaigns' => $followedCampaigns,
            'followsCount' => $followsCount,
            'platformTier' => $platformTier,
        ]);
    }

    /**
     * US29 / R107 / UI20: Show the form used to edit the individual user profile.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('pages.profile_edit', [
            'profileUser' => $user,
        ]);
    }

    /**
     * US29 / R108: Process the profile edition form submission.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:'.User::MAX_NAME_LENGTH],
            'contact_details' => ['nullable', 'string', 'max:'.User::MAX_CONTACT_DETAILS_LENGTH],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], FormGuidance::messages(), FormGuidance::attributes());

        if ($validator->fails()) {
            return redirect()
                ->route('users.edit', $user->id)
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $user->name = trim($validated['name']);
        $contact = isset($validated['contact_details']) ? trim($validated['contact_details']) : null;
        $user->contact_details = $contact === '' ? null : $contact;

        if ($request->hasFile('photo')) {
            $newPath = $request->file('photo')->store('profiles', 'public');
            $this->deleteLocalPhotoIfExists($user->photo);
            $user->photo = $newPath;
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteLocalPhotoIfExists($user->photo);
            $user->photo = null;
        }

        $user->save();

        return redirect()
            ->route('users.show', $user->id)
            ->withSuccess('Profile updated successfully.');
    }

    /**
     * US49: Instant one-click supporter skin/theme switcher directly from the user profile.
     */
    public function updateSupporterTheme(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $platformCampaign = Campaign::officialPlatformCampaign();
        $platformDonated = $platformCampaign
            ? $platformCampaign->donatedAmountBy($user->id, false)
            : 0.0;
        $platformTier = Campaign::platformPersonalMilestoneState($platformDonated);
        $unlockedSlugs = array_column($platformTier['unlockedMilestones'], 'slug');

        $validator = Validator::make($request->all(), [
            'equipped_platform_tier' => ['nullable', 'string', Rule::in(array_merge(['none'], $unlockedSlugs))],
        ], FormGuidance::messages(), FormGuidance::attributes());

        if ($validator->fails()) {
            return redirect()
                ->route('users.show', $user->id)
                ->withErrors($validator);
        }

        $equipped = $validator->validated()['equipped_platform_tier'] ?? null;
        $user->equipped_platform_tier = ($equipped === '' || $equipped === null) ? null : $equipped;
        $user->save();

        return redirect()->route('users.show', $user->id);
    }

    /**
     * US30 (R109, TRAN04): self-service account deletion with data anonymization.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $rules = [
            'confirm_delete' => ['accepted'],
        ];

        if ($user->password_hash !== null) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
        }

        Validator::make(
            $request->all(),
            $rules,
            FormGuidance::messages(),
            FormGuidance::attributes()
        )->validate();

        $isAdmin = DB::table('administrator')->where('id', $user->id)->exists();

        if ($isAdmin) {
            if (DB::table('administrator')->count() <= 1) {
                return back()->withErrors([
                    'delete_account' => 'The last administrator account cannot be deleted.',
                ]);
            }

            if (DB::table('category')->where('administrator_id', $user->id)->exists()) {
                return back()->withErrors([
                    'delete_account' => 'Assign your categories to another administrator before deleting this account.',
                ]);
            }
        }

        $photoPath = $user->photo;
        $oldEmail = $user->email;

        // The transaction runs at SERIALIZABLE and touches several tables, so a
        // concurrent deletion can make PostgreSQL abort it with a serialization
        // failure (SQLSTATE 40001). Retry instead of returning a 500.
        DB::transaction(function () use ($user, $isAdmin, $oldEmail): void {
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            }

            DB::select("SELECT set_config('app.current_user_id', ?, true)", [(string) $user->id]);
            DB::select("SELECT set_config('app.is_admin', ?, true)", [$isAdmin ? 'true' : 'false']);

            DB::table('notification')->where('user_id', $user->id)->delete();
            DB::table('follow')->where('user_id', $user->id)->delete();
            DB::table('account_appeal')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();

            DB::table('contribution')
                ->where('user_id', $user->id)
                ->update([
                    'user_id' => null,
                    'is_anonymous' => true,
                ]);

            DB::table('campaign')
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'archived']);

            if ($isAdmin) {
                DB::table('media')->where('administrator_id', $user->id)->update(['administrator_id' => null]);
                DB::table('account_appeal')->where('reviewed_by', $user->id)->update(['reviewed_by' => null]);
                DB::table('administrator')->where('id', $user->id)->delete();
            }

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'name' => 'Deleted user',
                    'email' => 'deleted+' . $user->id . '@deleted.local',
                    'photo' => null,
                    'contact_details' => null,
                    'equipped_platform_tier' => null,
                    'password_hash' => null,
                    'remember_token' => null,
                    'google_id' => null,
                    'status' => 'banned',
                ]);
        }, 3);

        $this->deleteLocalPhotoIfExists($photoPath);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->withSuccess('Your account has been deleted and your personal data has been removed.');
    }

    /**
     * Delete a previously uploaded local profile photo without touching external URLs.
     */
    private function deleteLocalPhotoIfExists(?string $photoPath): void
    {
        if (! $photoPath) {
            return;
        }

        if (str_starts_with($photoPath, 'http://') || str_starts_with($photoPath, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($photoPath);
    }
}
