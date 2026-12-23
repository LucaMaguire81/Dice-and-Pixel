<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountAppealController;
use App\Models\AccountAppeal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US07AppealSuspensionTest extends TestCase
{
    private const APPEAL_MESSAGE = 'My account was suspended by mistake and I would like it reviewed.';

    protected function setUp(): void
    {
        parent::setUp();

        // Reset the richer demo dataset so every test starts from a known state.
        // It includes the suspended account used by the appeal scenarios, and
        // truncating users also clears account_appeal.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));
    }

    protected function tearDown(): void
    {
        // Restore the demo dataset so later test classes do not inherit the
        // suspended/banned account statuses used by the login scenarios.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));

        parent::tearDown();
    }

    /**
     * US07: the appeal form is public, so guests can open it.
     */
    public function test_guest_can_see_the_public_appeal_form(): void
    {
        $response = $this->get('/appeal');

        $response->assertStatus(200);
        $response->assertSee('Appeal a suspension');
        $response->assertSee('Account e-mail');
        $response->assertSee('Submit appeal');
    }

    /**
     * US07: a suspended account can submit an appeal.
     */
    public function test_suspended_user_can_submit_an_appeal(): void
    {
        $user = $this->setStatus(2, 'suspended');

        $response = $this->post('/appeal', [
            'email' => $user->email,
            'message' => self::APPEAL_MESSAGE,
        ]);

        $response->assertRedirect('/appeal');
        $response->assertSessionHas('success', AccountAppealController::GENERIC_SUCCESS_MESSAGE);

        $this->assertDatabaseHas('account_appeal', [
            'user_id' => $user->id,
            'message' => self::APPEAL_MESSAGE,
            'status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'decision_reason' => null,
        ]);
    }

    /**
     * US07: a banned account can submit an appeal too.
     */
    public function test_banned_user_can_submit_an_appeal(): void
    {
        $user = $this->setStatus(3, 'banned');

        $response = $this->post('/appeal', [
            'email' => $user->email,
            'message' => self::APPEAL_MESSAGE,
        ]);

        $response->assertRedirect('/appeal');
        $response->assertSessionHas('success', AccountAppealController::GENERIC_SUCCESS_MESSAGE);

        $this->assertDatabaseHas('account_appeal', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
    }

    /**
     * US07: an active account cannot appeal, but the response stays generic.
     */
    public function test_active_user_cannot_submit_an_appeal(): void
    {
        $user = User::findOrFail(2);

        $response = $this->post('/appeal', [
            'email' => $user->email,
            'message' => self::APPEAL_MESSAGE,
        ]);

        $response->assertRedirect('/appeal');
        $response->assertSessionHas('success', AccountAppealController::GENERIC_SUCCESS_MESSAGE);

        $this->assertSame(0, AccountAppeal::query()->where('user_id', $user->id)->count());
    }

    /**
     * US07: unknown e-mails receive the same confirmation as eligible ones.
     */
    public function test_unknown_email_receives_a_generic_response(): void
    {
        $response = $this->post('/appeal', [
            'email' => 'nobody@example.com',
            'message' => self::APPEAL_MESSAGE,
        ]);

        $response->assertRedirect('/appeal');
        $response->assertSessionHas('success', AccountAppealController::GENERIC_SUCCESS_MESSAGE);

        $this->assertSame(0, AccountAppeal::query()->count());
    }

    /**
     * US07: only one pending appeal is stored per user.
     */
    public function test_a_second_pending_appeal_is_blocked(): void
    {
        $user = $this->setStatus(2, 'suspended');

        $this->post('/appeal', [
            'email' => $user->email,
            'message' => self::APPEAL_MESSAGE,
        ])->assertRedirect('/appeal');

        $second = $this->post('/appeal', [
            'email' => $user->email,
            'message' => 'A second appeal with a different explanation.',
        ]);

        $second->assertRedirect('/appeal');
        $second->assertSessionHas('success', AccountAppealController::GENERIC_SUCCESS_MESSAGE);

        $this->assertSame(1, AccountAppeal::query()->where('user_id', $user->id)->count());

        $this->assertDatabaseHas('account_appeal', [
            'user_id' => $user->id,
            'message' => self::APPEAL_MESSAGE,
            'status' => 'pending',
        ]);
    }

    /**
     * US07: appeal submissions are rate limited.
     */
    public function test_appeal_submissions_are_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/appeal', [
                'email' => "unknown{$attempt}@example.com",
                'message' => self::APPEAL_MESSAGE,
            ])->assertRedirect('/appeal');
        }

        $this->post('/appeal', [
            'email' => 'unknown6@example.com',
            'message' => self::APPEAL_MESSAGE,
        ])->assertStatus(429);
    }

    /**
     * US07: guests and non-administrators cannot access the appeal review area.
     */
    public function test_guest_and_non_admin_cannot_access_admin_appeals(): void
    {
        $this->get('/admin/appeals')
            ->assertStatus(302)
            ->assertRedirect('/login');

        $this->post('/admin/appeals/1/review', ['status' => 'accepted'])
            ->assertStatus(302)
            ->assertRedirect('/login');

        $nonAdmin = User::findOrFail(2);

        $this->actingAs($nonAdmin)
            ->get('/admin/appeals')
            ->assertStatus(403);

        $this->actingAs($nonAdmin)
            ->post('/admin/appeals/1/review', ['status' => 'accepted'])
            ->assertStatus(403);
    }

    /**
     * US07: an administrator can list appeals and accept one, restoring the account.
     */
    public function test_admin_can_accept_an_appeal_and_restore_the_account(): void
    {
        $user = $this->setStatus(2, 'suspended');
        $appeal = $this->createPendingAppeal($user);
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get('/admin/appeals')
            ->assertStatus(200)
            ->assertSee('Suspension appeals')
            ->assertSee($user->email)
            ->assertSee(self::APPEAL_MESSAGE)
            ->assertSee('Pending');

        $response = $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/review", [
            'status' => 'accepted',
            'decision_reason' => 'The suspension was a mistake.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/appeals');
        $response->assertSessionHas('success');

        $appeal->refresh();
        $this->assertSame('accepted', $appeal->status);
        $this->assertSame($admin->id, $appeal->reviewed_by);
        $this->assertNotNull($appeal->reviewed_at);
        $this->assertSame('The suspension was a mistake.', $appeal->decision_reason);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => 'active',
        ]);
    }

    /**
     * US07: rejecting an appeal records the decision but keeps the account blocked.
     */
    public function test_admin_can_reject_an_appeal_without_changing_the_account_status(): void
    {
        $user = $this->setStatus(3, 'banned');
        $appeal = $this->createPendingAppeal($user);
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/review", [
            'status' => 'rejected',
            'decision_reason' => 'The ban remains in place.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/appeals');
        $response->assertSessionHas('success');

        $appeal->refresh();
        $this->assertSame('rejected', $appeal->status);
        $this->assertSame($admin->id, $appeal->reviewed_by);
        $this->assertNotNull($appeal->reviewed_at);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => 'banned',
        ]);
    }

    /**
     * US07: suspended and banned accounts cannot authenticate and are pointed
     * to the appeal form, while active accounts keep working.
     */
    public function test_suspended_and_banned_login_is_blocked_but_active_login_works(): void
    {
        $suspended = $this->setStatus(2, 'suspended');

        $this->post('/login', [
            'email' => $suspended->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('appeal', session('errors')->first('email'));

        $banned = $this->setStatus(3, 'banned');

        $this->post('/login', [
            'email' => $banned->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('appeal', session('errors')->first('email'));

        $active = User::findOrFail(4);

        $response = $this->post('/login', [
            'email' => $active->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($active);
    }

    /**
     * Set a user's account status without touching the A6 sample data.
     */
    private function setStatus(int $userId, string $status): User
    {
        $user = User::findOrFail($userId);
        $user->status = $status;
        $user->save();

        return $user;
    }

    /**
     * Create a pending appeal directly so review tests start from a known row.
     */
    private function createPendingAppeal(User $user): AccountAppeal
    {
        return AccountAppeal::create([
            'user_id' => $user->id,
            'message' => self::APPEAL_MESSAGE,
            'status' => 'pending',
        ]);
    }
}
