<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US27ContributionsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R406 (USR): guests are redirected to the login page.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $owner = $this->backer();

        $this->get("/users/{$owner->id}/contributions")->assertRedirect('/login');
    }

    /**
     * R406 (OWN): the owner sees the contributions they made.
     */
    public function test_owner_sees_their_contributions(): void
    {
        $owner = $this->backer();

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/contributions");

        $response->assertStatus(200);
        $response->assertSee('My contributions');
        $response->assertSee('Neon Depths');
        $response->assertSee('Monetary');
        $response->assertSee('500.00 EUR');
        $response->assertSee('Like');
        $response->assertSee('Valid');
    }

    /**
     * R406 (OWN): another authenticated user gets a 403.
     */
    public function test_user_cannot_view_another_users_contributions(): void
    {
        $owner = $this->backer();
        $other = User::where('email', 'creator1@diceandpixel.pt')->firstOrFail();

        $this->actingAs($other)
            ->get("/users/{$owner->id}/contributions")
            ->assertForbidden();
    }

    /**
     * Contributions invalidated after a suspension are flagged as such.
     */
    public function test_invalidated_contribution_is_flagged(): void
    {
        $owner = $this->backer();

        $contribution = Contribution::where('user_id', $owner->id)->firstOrFail();
        DB::table('contribution')
            ->where('id', $contribution->id)
            ->update(['is_valid' => false]);

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/contributions");

        $response->assertStatus(200);
        $response->assertSee('Invalidated');
    }

    private function backer(): User
    {
        return User::where('email', 'backer@diceandpixel.pt')->firstOrFail();
    }
}
