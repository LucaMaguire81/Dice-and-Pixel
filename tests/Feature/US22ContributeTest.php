<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\User;
use App\Services\StripeCheckoutService;
use App\Support\StripeCheckoutSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Mockery\MockInterface;
use Tests\TestCase;

class US22ContributeTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R401 / R402 (USR): guests are redirected to login when attempting to contribute.
     */
    public function test_guest_is_redirected_to_login_when_contributing(): void
    {
        $this->post('/campaigns/1/contributions', ['amount' => 25.00])
            ->assertRedirect('/login');

        $this->post('/campaigns/1/contributions/non-monetary', ['type' => 'like'])
            ->assertRedirect('/login');
    }

    /**
     * R401 / US47: a monetary contribution starts a hosted Stripe Checkout
     * session. The contribution itself is only recorded after the payment.
     */
    public function test_monetary_contribution_redirects_to_stripe_checkout(): void
    {
        $backer = User::findOrFail(4);
        $monetaryBefore = MonetaryContribution::count();

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSession')
                ->once()
                ->andReturn('https://checkout.stripe.com/c/pay/cs_test_123');
        });

        $response = $this->actingAs($backer)->post('/campaigns/1/contributions', [
            'amount' => 75.50,
        ]);

        $response->assertStatus(303);
        $response->assertHeader('Location', 'https://checkout.stripe.com/c/pay/cs_test_123');

        // The payment is still pending: no monetary contribution exists yet.
        $this->assertSame($monetaryBefore, MonetaryContribution::count());
    }

    /**
     * R402: an authenticated user can make like and socialSupport non-monetary contributions.
     */
    public function test_authenticated_user_can_make_non_monetary_contributions(): void
    {
        $backer = User::findOrFail(4);

        foreach (['like', 'socialSupport'] as $type) {
            $response = $this->actingAs($backer)->post('/campaigns/3/contributions/non-monetary', [
                'type' => $type,
            ]);

            $response->assertStatus(302);
            $response->assertRedirect('/campaigns/3');

            $latest = Contribution::where('user_id', $backer->id)
                ->where('campaign_id', 3)
                ->orderByDesc('id')
                ->firstOrFail();

            $this->assertDatabaseHas('non_monetary_contribution', [
                'id' => $latest->id,
                'type' => $type,
            ]);
        }
    }

    /**
     * R401 / R408 / TRIGGER01: anonymous contributions keep user_id in DB for history,
     * while hiding user identity on the public campaign page and in the JSON API.
     */
    public function test_anonymous_contribution_hides_user_on_public_page_and_api(): void
    {
        $backer = User::findOrFail(4);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Anonymous Test Campaign',
            'description' => 'A fresh campaign with no other contributions.',
            'goal' => 5000.00,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => 2,
        ]);

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock) use ($campaign): void {
            $mock->shouldReceive('retrieveSession')
                ->once()
                ->with('cs_test_anon')
                ->andReturn(new StripeCheckoutSession(
                    id: 'cs_test_anon',
                    paymentStatus: 'paid',
                    amountTotal: 4000,
                    paymentIntentId: 'pi_test_anon',
                    campaignId: $campaign->id,
                    userId: 4,
                    isAnonymous: true,
                ));
        });

        $response = $this->actingAs($backer)
            ->get("/campaigns/{$campaign->id}/contributions/complete?session_id=cs_test_anon");

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$campaign->id}");

        $contribution = Contribution::where('user_id', $backer->id)
            ->where('campaign_id', $campaign->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertTrue((bool) $contribution->is_anonymous);
        $this->assertSame($backer->id, $contribution->user_id);

        Auth::logout();
        $publicPage = $this->get("/campaigns/{$campaign->id}");
        $publicPage->assertStatus(200);
        $publicPage->assertSee('Anonymous backer');
        $publicPage->assertDontSee($backer->name);

        $apiResponse = $this->getJson("/api/campaigns/{$campaign->id}/contributions");
        $apiResponse->assertStatus(200);

        $entry = collect($apiResponse->json())->firstWhere('id', $contribution->id);
        $this->assertNotNull($entry);
        $this->assertTrue($entry['is_anonymous']);
        $this->assertEquals(40.0, $entry['amount']);
        $this->assertArrayNotHasKey('user', $entry);
    }

    /**
     * A campaign creator cannot contribute to their own campaign (403).
     */
    public function test_creator_cannot_contribute_to_own_campaign(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->post('/campaigns/1/contributions', ['amount' => 100.00])
            ->assertForbidden();

        $this->actingAs($creator)
            ->post('/campaigns/1/contributions/non-monetary', ['type' => 'like'])
            ->assertForbidden();
    }

    /**
     * R401 / R402 (302Error): invalid contribution inputs redirect back to the campaign with errors.
     */
    public function test_invalid_contribution_input_redirects_to_campaign_with_errors(): void
    {
        $backer = User::findOrFail(4);

        $monetaryResponse = $this->actingAs($backer)->post('/campaigns/1/contributions', [
            'amount' => 0,
        ]);
        $monetaryResponse->assertStatus(302);
        $monetaryResponse->assertRedirect('/campaigns/1');
        $monetaryResponse->assertSessionHasErrors(['amount']);

        $nonMonetaryResponse = $this->actingAs($backer)->post('/campaigns/1/contributions/non-monetary', [
            'type' => 'invalid',
        ]);
        $nonMonetaryResponse->assertStatus(302);
        $nonMonetaryResponse->assertRedirect('/campaigns/1');
        $nonMonetaryResponse->assertSessionHasErrors(['type']);
    }

    /**
     * Archived or non-active campaigns cannot receive new contributions.
     */
    public function test_cannot_contribute_to_inactive_or_archived_campaign(): void
    {
        $backer = User::findOrFail(4);
        $category = Category::firstOrFail();

        $archived = Campaign::create([
            'title' => 'Archived Adventure',
            'description' => 'No longer accepting pledges.',
            'goal' => 3000.00,
            'deadline' => now()->addDays(20),
            'status' => 'archived',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => 2,
        ]);

        $response = $this->actingAs($backer)->post("/campaigns/{$archived->id}/contributions", [
            'amount' => 25.00,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect("/campaigns/{$archived->id}");
        $response->assertSessionHasErrors(['contribution']);
    }

    /**
     * R408 (PUB): public API returns campaign contributions as JSON and 404 for missing campaign.
     */
    public function test_public_api_returns_campaign_contributions_json_and_404_for_missing(): void
    {
        $response = $this->getJson('/api/campaigns/1/contributions');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'amount' => 500,
            'is_anonymous' => false,
        ]);
        $response->assertJsonFragment([
            'type' => 'like',
            'is_anonymous' => false,
        ]);

        $this->getJson('/api/campaigns/999999/contributions')
            ->assertStatus(404)
            ->assertJson(['message' => 'Campaign not found.']);
    }

    /**
     * R402: AJAX non-monetary support returns the contribution and updated counts.
     */
    public function test_non_monetary_contribution_returns_json_for_ajax_requests(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->postJson('/campaigns/3/contributions/non-monetary', [
            'type' => 'like',
        ]);

        $response->assertCreated()
            ->assertJsonPath('contribution.type', 'like')
            ->assertJsonStructure([
                'message',
                'contribution' => ['id', 'date', 'is_anonymous', 'type'],
                'counts' => ['likes', 'social_support', 'contributions'],
            ]);

        $this->assertIsInt($response->json('counts.likes'));
        $this->assertIsInt($response->json('counts.social_support'));
        $this->assertIsInt($response->json('counts.contributions'));
    }

    /**
     * R402: AJAX validation failures return 422 JSON errors.
     */
    public function test_non_monetary_contribution_returns_validation_errors_as_json(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->postJson('/campaigns/1/contributions/non-monetary', ['type' => 'invalid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }

    /**
     * R402: the same action toggles a support. The seeded backer already liked
     * campaign 1, so sending a like retracts it and sending it again restores it.
     */
    public function test_user_can_retract_and_restore_a_like(): void
    {
        $backer = User::findOrFail(4);
        $countBefore = Contribution::where('user_id', $backer->id)
            ->where('campaign_id', 1)
            ->count();

        $this->actingAs($backer)
            ->post('/campaigns/1/contributions/non-monetary', ['type' => 'like'])
            ->assertRedirect('/campaigns/1')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Your like has been removed.');

        $this->assertSame(
            $countBefore - 1,
            Contribution::where('user_id', $backer->id)->where('campaign_id', 1)->count()
        );
        $this->assertDatabaseMissing('non_monetary_contribution', [
            'id' => 2,
            'type' => 'like',
        ]);

        $this->actingAs($backer)
            ->post('/campaigns/1/contributions/non-monetary', ['type' => 'like'])
            ->assertRedirect('/campaigns/1')
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $countBefore,
            Contribution::where('user_id', $backer->id)->where('campaign_id', 1)->count()
        );
    }

    /**
     * R402: AJAX toggling reports the new state and keeps like and social
     * support as two independent supports.
     */
    public function test_ajax_toggle_reports_supported_state(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->postJson('/campaigns/3/contributions/non-monetary', ['type' => 'socialSupport'])
            ->assertCreated()
            ->assertJsonPath('supported', true);

        $this->actingAs($backer)
            ->postJson('/campaigns/3/contributions/non-monetary', ['type' => 'socialSupport'])
            ->assertOk()
            ->assertJsonPath('supported', false)
            ->assertJsonPath('message', 'Your social support has been removed.')
            ->assertJsonStructure(['message', 'supported', 'counts' => ['likes', 'social_support', 'contributions']]);

        // A like is a different support and is still accepted.
        $this->actingAs($backer)
            ->postJson('/campaigns/3/contributions/non-monetary', ['type' => 'like'])
            ->assertCreated()
            ->assertJsonPath('supported', true);
    }

    /**
     * R402 / UI: the campaign page shows "Unlike" for a support already given,
     * so the same button can retract it.
     */
    public function test_campaign_page_shows_unlike_when_support_already_given(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->get('/campaigns/1');

        $response->assertStatus(200);
        $response->assertSee('data-supported-label="Unlike"', false);
        $response->assertSee('>Unlike<', false);
        $response->assertSee('aria-pressed="true"', false);
        $response->assertDontSee('>Like Campaign<', false);
    }

    /**
     * R401: monetary contributions exceeding the maximum allowed amount are rejected.
     */
    public function test_monetary_contribution_exceeding_max_amount_is_rejected(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->post('/campaigns/1/contributions', [
            'amount' => Contribution::MAX_MONETARY_AMOUNT + 0.01,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasErrors(['amount']);
    }
}
