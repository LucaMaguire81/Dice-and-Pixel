<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\Contribution;
use App\Models\User;
use App\Services\StripeCheckoutService;
use App\Support\StripeCheckoutSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * US23 — Contribute anonymously (Innovation).
 */
class US23ContributeAnonymouslyTest extends TestCase
{
    use DatabaseTransactions;

    private function createFreshCampaign(int $ownerId = 2): Campaign
    {
        $category = Category::firstOrFail();

        return Campaign::create([
            'title' => 'US23 Privacy Showcase Campaign',
            'description' => 'Fresh campaign to verify anonymous contribution masking and toggling.',
            'goal' => 5000.00,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $ownerId,
        ]);
    }

    /**
     * US47: monetary contributions are recorded after Stripe confirms the
     * payment, so the anonymity tests drive the completion endpoint with a
     * faked, already-paid Checkout Session.
     */
    private function recordMonetaryThroughCheckout(
        User $backer,
        Campaign $campaign,
        int $amountCents,
        bool $isAnonymous = false,
    ): Contribution {
        $sessionId = 'cs_test_'.$campaign->id.'_'.$backer->id;

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock) use ($sessionId, $campaign, $backer, $amountCents, $isAnonymous): void {
            $mock->shouldReceive('retrieveSession')
                ->with($sessionId)
                ->andReturn(new StripeCheckoutSession(
                    id: $sessionId,
                    paymentStatus: 'paid',
                    amountTotal: $amountCents,
                    paymentIntentId: 'pi_'.$sessionId,
                    campaignId: $campaign->id,
                    userId: $backer->id,
                    isAnonymous: $isAnonymous,
                ));
        });

        $this->actingAs($backer)
            ->get("/campaigns/{$campaign->id}/contributions/complete?session_id={$sessionId}")
            ->assertRedirect("/campaigns/{$campaign->id}");

        return Contribution::where('campaign_id', $campaign->id)
            ->where('user_id', $backer->id)
            ->orderByDesc('id')
            ->firstOrFail();
    }

    public function test_monetary_anonymous_contribution_hides_identity_across_campaign_api_and_backers_while_keeping_private_history(): void
    {
        $creator = User::findOrFail(2);
        $backer = User::findOrFail(9); // Ana Backer
        $campaign = $this->createFreshCampaign($creator->id);

        $contribution = $this->recordMonetaryThroughCheckout($backer, $campaign, 7500, true);

        $this->assertTrue((bool) $contribution->is_anonymous);
        $this->assertSame($backer->id, $contribution->user_id);
        $this->assertEquals(75.00, $campaign->raisedAmount());

        Auth::logout();

        $publicPage = $this->get("/campaigns/{$campaign->id}");
        $publicPage->assertOk();
        $publicPage->assertSee('Anonymous backer');
        $publicPage->assertDontSee($backer->name);

        $apiResponse = $this->getJson("/api/campaigns/{$campaign->id}/contributions");
        $apiResponse->assertOk();
        $entry = collect($apiResponse->json())->firstWhere('id', $contribution->id);
        $this->assertNotNull($entry);
        $this->assertTrue($entry['is_anonymous']);
        $this->assertArrayNotHasKey('user', $entry);

        $backersPage = $this->actingAs($creator)->get("/campaigns/{$campaign->id}/backers");
        $backersPage->assertOk();
        $backersPage->assertSee('Anonymous backer');
        $backersPage->assertDontSee($backer->name);

        $historyPage = $this->actingAs($backer)->get("/users/{$backer->id}/contributions");
        $historyPage->assertOk();
        $historyPage->assertSee($campaign->title);
        $historyPage->assertSee('75.00 EUR');
        // Assert the row badge itself: a bare "Anonymous" also matches the filter
        // chip label and would pass even if the row were rendered as public.
        $historyPage->assertSee('bi-incognito', false);
        $historyPage->assertSee('Make public');
    }

    public function test_non_monetary_anonymous_support_hides_identity_in_ajax_and_public_views(): void
    {
        $backer = User::findOrFail(9); // Ana Backer
        $campaign = $this->createFreshCampaign();

        $response = $this->actingAs($backer)->postJson("/campaigns/{$campaign->id}/contributions/non-monetary", [
            'type' => 'like',
            'is_anonymous' => '1',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('supported', true);
        $response->assertJsonPath('contribution.is_anonymous', true);
        $this->assertArrayNotHasKey('user', $response->json('contribution'));

        Auth::logout();

        $publicPage = $this->get("/campaigns/{$campaign->id}");
        $publicPage->assertOk();
        $publicPage->assertSee('Anonymous backer');
        $publicPage->assertDontSee($backer->name);
    }

    public function test_creator_cannot_bypass_self_contribution_rule_using_anonymous_option(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->post('/campaigns/1/contributions', [
                'amount' => 50.00,
                'is_anonymous' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($creator)
            ->post('/campaigns/1/contributions/non-monetary', [
                'type' => 'like',
                'is_anonymous' => '1',
            ])
            ->assertForbidden();
    }

    public function test_owner_can_toggle_contribution_visibility_between_public_and_anonymous(): void
    {
        $creator = User::findOrFail(2);
        $backer = User::findOrFail(9); // Ana Backer
        $campaign = $this->createFreshCampaign($creator->id);

        $contribution = $this->recordMonetaryThroughCheckout($backer, $campaign, 6000);

        $this->assertFalse((bool) $contribution->is_anonymous);

        Auth::logout();
        $this->get("/campaigns/{$campaign->id}")->assertOk()->assertSee($backer->name);

        // Toggle Public -> Anonymous
        $this->actingAs($backer)
            ->from("/users/{$backer->id}/contributions")
            ->post("/contributions/{$contribution->id}/visibility")
            ->assertRedirect("/users/{$backer->id}/contributions");

        $contribution->refresh();
        $this->assertTrue((bool) $contribution->is_anonymous);

        Auth::logout();
        $publicAnon = $this->get("/campaigns/{$campaign->id}");
        $publicAnon->assertOk();
        $publicAnon->assertSee('Anonymous backer');
        $publicAnon->assertDontSee($backer->name);

        $apiAnon = $this->getJson("/api/campaigns/{$campaign->id}/contributions");
        $entryAnon = collect($apiAnon->json())->firstWhere('id', $contribution->id);
        $this->assertTrue($entryAnon['is_anonymous']);
        $this->assertArrayNotHasKey('user', $entryAnon);

        $backersAnon = $this->actingAs($creator)->get("/campaigns/{$campaign->id}/backers");
        $backersAnon->assertOk();
        $backersAnon->assertSee('Anonymous backer');
        $backersAnon->assertDontSee($backer->name);

        // Toggle Anonymous -> Public
        $this->actingAs($backer)
            ->from("/users/{$backer->id}/contributions")
            ->post("/contributions/{$contribution->id}/visibility")
            ->assertRedirect("/users/{$backer->id}/contributions");

        $contribution->refresh();
        $this->assertFalse((bool) $contribution->is_anonymous);

        Auth::logout();
        $this->get("/campaigns/{$campaign->id}")->assertOk()->assertSee($backer->name);
    }

    public function test_visibility_toggle_blocks_guests_other_users_and_invalidated_contributions(): void
    {
        $other = User::findOrFail(3);
        $owner = User::findOrFail(4);

        $this->post('/contributions/1/visibility')->assertRedirect('/login');

        $this->actingAs($other)
            ->post('/contributions/1/visibility')
            ->assertForbidden();

        DB::table('contribution')->where('id', 1)->update(['is_valid' => false]);

        $response = $this->actingAs($owner)
            ->from("/users/{$owner->id}/contributions")
            ->post('/contributions/1/visibility');

        $response->assertRedirect("/users/{$owner->id}/contributions");
        $response->assertSessionHasErrors(['visibility']);
        $this->assertFalse((bool) Contribution::findOrFail(1)->is_anonymous);
    }

    public function test_user_can_filter_own_contribution_history_by_visibility(): void
    {
        $rui = User::findOrFail(10);

        $anonymousOnly = $this->actingAs($rui)->get('/users/10/contributions?visibility=anonymous');
        $anonymousOnly->assertOk();
        $anonymousOnly->assertSee('Neon Depths');
        $anonymousOnly->assertSee('100.00 EUR');
        $anonymousOnly->assertSee('Make public');
        $anonymousOnly->assertDontSee('1,200.00 EUR');

        $publicOnly = $this->actingAs($rui)->get('/users/10/contributions?visibility=public');
        $publicOnly->assertOk();
        $publicOnly->assertSee('1,200.00 EUR');
        $publicOnly->assertSee('Make anonymous');
        $publicOnly->assertDontSee('100.00 EUR');
    }

    /**
     * US30 interactions: a contribution whose account was deleted keeps no owner,
     * so the visibility policy must refuse it while public views stay anonymous.
     */
    public function test_contribution_of_a_deleted_account_cannot_be_toggled_and_stays_anonymous(): void
    {
        $campaign = $this->createFreshCampaign();
        $formerOwner = User::findOrFail(4);
        // A distinctive name is what proves the masking: the seeded generic names
        // also match unrelated page copy such as the "Backers" navigation entry.
        DB::table('users')->where('id', $formerOwner->id)->update(['name' => 'Ghost Contributor']);

        $contribution = $this->recordMonetaryThroughCheckout($formerOwner, $campaign, 2500, true);

        // US30 anonymises contributions this way when the account is deleted.
        DB::table('contribution')->where('id', $contribution->id)->update(['user_id' => null]);

        $this->actingAs($formerOwner)
            ->post("/contributions/{$contribution->id}/visibility", ['visibility' => 'public'])
            ->assertForbidden();

        $this->assertTrue((bool) Contribution::findOrFail($contribution->id)->is_anonymous);

        Auth::logout();
        $this->get("/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertSee('Anonymous backer')
            ->assertDontSee('Ghost Contributor');
    }

    /**
     * The form posts the wanted state, so repeating the request is idempotent
     * instead of flipping the flag back on a double submit or a stale page.
     */
    public function test_visibility_toggle_applies_the_posted_state_idempotently(): void
    {
        $owner = User::findOrFail(4);

        foreach ([1, 2] as $attempt) {
            $this->actingAs($owner)
                ->from("/users/{$owner->id}/contributions")
                ->post('/contributions/1/visibility', ['visibility' => 'anonymous'])
                ->assertRedirect("/users/{$owner->id}/contributions");

            $this->assertTrue(
                (bool) Contribution::findOrFail(1)->is_anonymous,
                "Attempt {$attempt} should keep the contribution anonymous."
            );
        }

        foreach ([1, 2] as $attempt) {
            $this->actingAs($owner)
                ->from("/users/{$owner->id}/contributions")
                ->post('/contributions/1/visibility', ['visibility' => 'public'])
                ->assertRedirect("/users/{$owner->id}/contributions");

            $this->assertFalse(
                (bool) Contribution::findOrFail(1)->is_anonymous,
                "Attempt {$attempt} should keep the contribution public."
            );
        }

        // Requests without an explicit state still flip, keeping old clients working.
        $this->actingAs($owner)->post('/contributions/1/visibility')->assertRedirect();
        $this->assertTrue((bool) Contribution::findOrFail(1)->is_anonymous);
    }
}
