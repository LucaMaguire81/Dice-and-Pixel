<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\Notification;
use App\Models\User;
use App\Services\StripeCheckoutService;
use App\Support\StripeCheckoutSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery\MockInterface;
use RuntimeException;
use Stripe\ApiRequestor;
use Stripe\Checkout\Session;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/**
 * US47: monetary contributions are paid through Stripe Checkout.
 *
 * Stripe calls are faked and webhook payloads are signed locally. Recording
 * contributions and refund decisions uses the real database.
 */
class US47StripePaymentTest extends TestCase
{
    use DatabaseTransactions;

    // ---------------------------------------------------------------- checkout

    public function test_monetary_contribution_creates_a_checkout_session_and_redirects(): void
    {
        $backer = User::findOrFail(4);
        $monetaryBefore = MonetaryContribution::count();

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSession')
                ->once()
                ->withArgs(fn (Campaign $campaign, User $user, int $cents, bool $anonymous): bool => $campaign->id === 1
                    && $user->id === 4
                    && $cents === 7550
                    && $anonymous === false)
                ->andReturn('https://checkout.stripe.com/c/pay/cs_test_123');
        });

        $response = $this->actingAs($backer)
            ->post('/campaigns/1/contributions', ['amount' => 75.50]);

        $response->assertStatus(303);
        $response->assertHeader('Location', 'https://checkout.stripe.com/c/pay/cs_test_123');

        // Nothing is recorded until Stripe confirms the payment.
        $this->assertSame($monetaryBefore, MonetaryContribution::count());
    }

    public function test_checkout_session_keeps_the_anonymous_flag(): void
    {
        $backer = User::findOrFail(4);

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSession')
                ->once()
                ->withArgs(fn (Campaign $campaign, User $user, int $cents, bool $anonymous): bool => $cents === 2500
                    && $anonymous === true)
                ->andReturn('https://checkout.stripe.com/c/pay/cs_test_anon');
        });

        $this->actingAs($backer)
            ->post('/campaigns/1/contributions', ['amount' => 25.00, 'is_anonymous' => '1'])
            ->assertStatus(303);
    }

    public function test_checkout_failure_returns_to_the_campaign_with_an_error(): void
    {
        $backer = User::findOrFail(4);
        $monetaryBefore = MonetaryContribution::count();

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSession')->once()->andThrow(new RuntimeException('Stripe is down.'));
        });

        $response = $this->actingAs($backer)
            ->post('/campaigns/1/contributions', ['amount' => 75.50]);

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasErrors(['contribution']);
        $this->assertSame($monetaryBefore, MonetaryContribution::count());
    }

    // -------------------------------------------------------------- completion

    public function test_a_paid_session_records_the_contribution_and_notifies_the_creator(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession());

        $response = $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123');

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', 'Thank you! Your monetary contribution has been recorded.');

        $this->get('/campaigns/1')->assertOk()
            ->assertSee('data-initial-panel="campaign-contribution-panel"', false)
            ->assertSee('Thank you! Your monetary contribution has been recorded.')
            ->assertSee('75.50 EUR');

        $contribution = Contribution::where('user_id', $backer->id)
            ->where('campaign_id', 1)
            ->whereHas('monetaryContribution', fn ($query) => $query->where('stripe_transaction_id', 'pi_test_7550'))
            ->firstOrFail();

        $this->assertTrue((bool) $contribution->is_valid);
        $this->assertFalse((bool) $contribution->is_anonymous);
        $this->assertDatabaseHas('monetary_contribution', [
            'id' => $contribution->id,
            'amount' => '75.50',
            'stripe_transaction_id' => 'pi_test_7550',
        ]);
        $this->assertDatabaseHas('notification', [
            'type' => 'contribution',
            'user_id' => 2,
            'campaign_id' => 1,
        ]);
    }

    public function test_the_completion_keeps_the_anonymous_flag(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession(amountTotal: 4000, isAnonymous: true));

        $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123')
            ->assertRedirect('/campaigns/1');

        $this->assertDatabaseHas('contribution', [
            'user_id' => 4,
            'campaign_id' => 1,
            'is_anonymous' => true,
        ]);
    }

    public function test_a_replayed_session_does_not_duplicate_the_contribution(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession());

        $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123')
            ->assertSessionHas('success', 'Thank you! Your monetary contribution has been recorded.');

        $response = $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123');

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHas('success', 'This payment has already been recorded.');
        $response->assertSessionHas('campaign_panel', 'campaign-contribution-panel');

        $this->assertSame(
            1,
            MonetaryContribution::where('stripe_transaction_id', 'pi_test_7550')->count()
        );
        $this->assertSame(
            2,
            Notification::where('type', 'contribution')
                ->where('user_id', 2)
                ->where('campaign_id', 1)
                ->count()
        );
    }

    public function test_an_unpaid_session_is_rejected(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession(paymentStatus: 'unpaid', paymentIntentId: null));

        $response = $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123');

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasErrors(['contribution']);
        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_7550']);
    }

    public function test_a_session_from_another_campaign_returns_404(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession(campaignId: 2));

        $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123')
            ->assertNotFound();
    }

    public function test_a_session_from_another_user_returns_403(): void
    {
        $backer = User::findOrFail(4);
        $this->fakeRetrieveSession($this->paidSession(userId: 2));

        $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123')
            ->assertForbidden();
    }

    public function test_the_completion_requires_a_session_id(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete');

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasErrors(['contribution']);
    }

    public function test_a_stripe_lookup_error_returns_to_the_campaign_with_an_error(): void
    {
        $backer = User::findOrFail(4);

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('retrieveSession')->once()->andThrow(new RuntimeException('Invalid session.'));
        });

        $response = $this->actingAs($backer)
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123');

        $response->assertRedirect('/campaigns/1');
        $response->assertSessionHasErrors(['contribution']);
    }

    public function test_a_cancelled_checkout_shows_a_message_on_the_campaign_page(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->get('/campaigns/1?payment=cancelled')
            ->assertOk()
            ->assertSee('Payment cancelled. You have not been charged.');
    }

    // ----------------------------------------------------------------- webhook

    public function test_a_signed_webhook_records_the_paid_session(): void
    {
        $response = $this->postSignedWebhook($this->webhookPayload());

        $response->assertOk()->assertJson(['received' => true]);

        $this->assertDatabaseHas('monetary_contribution', [
            'amount' => '42.00',
            'stripe_transaction_id' => 'pi_test_webhook',
        ]);
        $this->assertDatabaseHas('contribution', [
            'user_id' => 4,
            'campaign_id' => 1,
            'is_anonymous' => true,
        ]);
        $this->assertDatabaseHas('notification', [
            'type' => 'contribution',
            'user_id' => 2,
            'campaign_id' => 1,
        ]);
    }

    public function test_a_repeated_webhook_is_idempotent(): void
    {
        $payload = $this->webhookPayload();

        $this->postSignedWebhook($payload)->assertOk();
        $this->postSignedWebhook($payload)->assertOk();

        $this->assertSame(
            1,
            MonetaryContribution::where('stripe_transaction_id', 'pi_test_webhook')->count()
        );
    }

    public function test_a_suspended_campaign_requires_one_refund_even_if_it_reopens(): void
    {
        $session = $this->paidSession(paymentIntentId: 'pi_test_webhook');
        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock) use ($session): void {
            $mock->shouldReceive('retrieveSession')->with('cs_test_123')->andReturn($session);
            $mock->shouldReceive('requestRefund')->with('pi_test_webhook')->once();
        });

        $this->actingAs(User::findOrFail(1))
            ->put('/admin/campaigns/1/status', ['status' => 'suspended'])
            ->assertSessionHasNoErrors();

        $this->actingAs(User::findOrFail(4))
            ->get('/campaigns/1/contributions/complete?session_id=cs_test_123')
            ->assertRedirect('/campaigns')
            ->assertSessionMissing('campaign_panel')
            ->assertSessionHas('success', 'Your contribution could not be accepted. A refund was requested.');

        $this->actingAs(User::findOrFail(1))
            ->put('/admin/campaigns/1/status', ['status' => 'active'])
            ->assertSessionHasNoErrors();

        $this->postSignedWebhook($this->webhookPayload())->assertOk();
        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_webhook']);
        $this->assertDatabaseMissing('stripe_checkout_refund', [
            'payment_intent_id' => 'pi_test_webhook',
            'requested_at' => null,
        ]);
    }

    public function test_a_paid_session_for_a_deleted_campaign_requests_a_refund(): void
    {
        $creator = User::findOrFail(2);
        $this->actingAs($creator)->post('/campaigns', [
            'title' => 'Campaign with open checkout',
            'description' => 'Campaign without any recorded contributions.',
            'category_id' => 1,
            'goal' => 100,
            'deadline' => now()->addWeek()->toDateTimeString(),
            'pay_opening_fee' => 'on',
        ])->assertSessionHasNoErrors();
        $campaign = Campaign::where('title', 'Campaign with open checkout')->firstOrFail();

        $this->actingAs($creator)->delete(route('campaigns.destroy', $campaign))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('campaign', ['id' => $campaign->id]);

        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('requestRefund')->with('pi_test_webhook')->once();
        });

        $payload = $this->webhookPayload(campaignId: $campaign->id);
        $this->postSignedWebhook($payload)->assertOk();
        $this->postSignedWebhook($payload)->assertOk();

        $this->assertDatabaseHas('stripe_checkout_refund', ['payment_intent_id' => 'pi_test_webhook']);
        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_webhook']);
    }

    public function test_a_failed_refund_stays_pending_and_the_webhook_retries_it(): void
    {
        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('requestRefund')->with('pi_test_webhook')->once()
                ->andThrow(new RuntimeException('Stripe is unavailable.'));
            $mock->shouldReceive('requestRefund')->with('pi_test_webhook')->once()->andReturnNull();
        });

        $this->travel(91)->days();
        $payload = $this->webhookPayload();
        $this->postSignedWebhook($payload)->assertInternalServerError();
        $this->assertDatabaseHas('stripe_checkout_refund', [
            'payment_intent_id' => 'pi_test_webhook',
            'requested_at' => null,
        ]);

        $this->postSignedWebhook($payload)->assertOk();
        $this->assertDatabaseMissing('stripe_checkout_refund', [
            'payment_intent_id' => 'pi_test_webhook',
            'requested_at' => null,
        ]);
        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_webhook']);
    }

    public function test_a_replayed_webhook_keeps_a_contribution_recorded_before_suspension(): void
    {
        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('requestRefund');
        });

        $payload = $this->webhookPayload();
        $this->postSignedWebhook($payload)->assertOk();
        $this->actingAs(User::findOrFail(1))
            ->put('/admin/campaigns/1/status', ['status' => 'suspended'])
            ->assertSessionHasNoErrors();
        $this->postSignedWebhook($payload)->assertOk();

        $record = MonetaryContribution::where('stripe_transaction_id', 'pi_test_webhook')->firstOrFail();
        $this->assertDatabaseHas('contribution', ['id' => $record->id, 'is_valid' => false]);
        $this->assertDatabaseMissing('stripe_checkout_refund', ['payment_intent_id' => 'pi_test_webhook']);
    }

    public function test_a_full_refund_uses_a_stable_stripe_idempotency_key(): void
    {
        config(['services.stripe.secret' => 'sk_test_local']);
        $originalClient = ApiRequestor::httpClient();
        $client = \Mockery::mock(ClientInterface::class);
        $client->shouldReceive('request')->once()->withArgs(
            fn ($method, $url, $headers, $params) => $method === 'post'
                && str_ends_with($url, '/v1/refunds')
                && in_array('Idempotency-Key: contribution-refund:pi_test_webhook', $headers, true)
                && $params === ['payment_intent' => 'pi_test_webhook']
        )->andReturn(['{"id":"re_test","object":"refund","status":"pending"}', 200, []]);

        ApiRequestor::setHttpClient($client);

        try {
            $this->app->make(StripeCheckoutService::class)->requestRefund('pi_test_webhook');
        } finally {
            ApiRequestor::setHttpClient($originalClient);
        }
    }

    public function test_a_webhook_with_an_invalid_signature_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $payload = $this->webhookPayload();
        $timestamp = time();

        $response = $this->call('POST', '/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1=not-a-real-signature",
        ], $payload);

        $response->assertStatus(400);
        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_webhook']);
    }

    public function test_a_webhook_for_another_event_type_is_acknowledged_without_recording(): void
    {
        $payload = $this->webhookPayload(type: 'checkout.session.expired');

        $this->postSignedWebhook($payload)->assertOk();

        $this->assertDatabaseMissing('monetary_contribution', ['stripe_transaction_id' => 'pi_test_webhook']);
    }

    public function test_a_webhook_without_a_configured_secret_fails_loudly(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $this->call('POST', '/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $this->webhookPayload())
            ->assertStatus(500);
    }

    // ----------------------------------------------------------------- helpers

    public function test_map_session_reads_an_expanded_payment_intent_and_missing_metadata(): void
    {
        $service = app(StripeCheckoutService::class);

        $session = Session::constructFrom([
            'id' => 'cs_mapped',
            'payment_status' => 'paid',
            'amount_total' => 1234,
            'payment_intent' => ['id' => 'pi_object'],
            'metadata' => [
                'campaign_id' => '7',
                'user_id' => '9',
                'is_anonymous' => '1',
            ],
        ]);

        $mapped = $service->mapSession($session);

        $this->assertTrue($mapped->isPaid());
        $this->assertSame('pi_object', $mapped->paymentIntentId);
        $this->assertSame(1234, $mapped->amountTotal);
        $this->assertSame(7, $mapped->campaignId);
        $this->assertSame(9, $mapped->userId);
        $this->assertTrue($mapped->isAnonymous);

        $empty = $service->mapSession(Session::constructFrom([
            'id' => 'cs_empty',
            'payment_status' => 'unpaid',
            'amount_total' => 0,
        ]));

        $this->assertFalse($empty->isPaid());
        $this->assertNull($empty->paymentIntentId);
        $this->assertNull($empty->campaignId);
        $this->assertNull($empty->userId);
        $this->assertFalse($empty->isAnonymous);
    }

    private function fakeRetrieveSession(StripeCheckoutSession $session): void
    {
        $this->partialMock(StripeCheckoutService::class, function (MockInterface $mock) use ($session): void {
            $mock->shouldReceive('retrieveSession')
                ->with('cs_test_123')
                ->andReturn($session);
        });
    }

    private function paidSession(
        string $paymentStatus = 'paid',
        ?string $paymentIntentId = 'pi_test_7550',
        int $amountTotal = 7550,
        ?int $campaignId = 1,
        ?int $userId = 4,
        bool $isAnonymous = false,
    ): StripeCheckoutSession {
        return new StripeCheckoutSession(
            id: 'cs_test_123',
            paymentStatus: $paymentStatus,
            amountTotal: $amountTotal,
            paymentIntentId: $paymentIntentId,
            campaignId: $campaignId,
            userId: $userId,
            isAnonymous: $isAnonymous,
        );
    }

    private function webhookPayload(string $type = 'checkout.session.completed', int $campaignId = 1): string
    {
        return (string) json_encode([
            'id' => 'evt_test_1',
            'object' => 'event',
            'type' => $type,
            'data' => [
                'object' => [
                    'id' => 'cs_test_webhook',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'amount_total' => 4200,
                    'payment_intent' => 'pi_test_webhook',
                    'metadata' => [
                        'campaign_id' => (string) $campaignId,
                        'user_id' => '4',
                        'amount_cents' => '4200',
                        'is_anonymous' => '1',
                    ],
                ],
            ],
        ]);
    }

    private function postSignedWebhook(string $payload)
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }
}
