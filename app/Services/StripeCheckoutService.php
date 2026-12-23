<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\User;
use App\Support\NotificationDispatcher;
use App\Support\StripeCheckoutOutcome;
use App\Support\StripeCheckoutSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Exception\InvalidRequestException;
use Stripe\Refund;
use Stripe\Stripe;

/**
 * US47: isolated access to Stripe Checkout.
 *
 * The application never sees card data: `createSession` redirects the browser
 * to a page hosted by Stripe, and `retrieveSession` reads back the result. The
 * service is bound in the container, so the feature tests replace the two
 * network calls with fakes while exercising the real recording code.
 */
class StripeCheckoutService
{
    /**
     * Create a hosted Checkout Session and return the URL to redirect to.
     */
    public function createSession(Campaign $campaign, User $user, int $amountCents, bool $isAnonymous): string
    {
        if ($amountCents <= 0) {
            throw new RuntimeException('A contribution must be greater than zero.');
        }

        $this->configure();

        $cancelUrl = $campaign->isOfficialPlatform()
            ? route('platform.support')
            : route('campaigns.show', $campaign->id);

        $session = Session::create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'client_reference_id' => (string) $user->id,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $this->currency(),
                    'unit_amount' => $amountCents,
                    'product_data' => [
                        'name' => 'Contribution to '.$campaign->title,
                    ],
                ],
            ]],
            // The amount, campaign and user are duplicated in the metadata so
            // that the completion endpoint and the webhook can validate that a
            // session belongs to this campaign and this user.
            'metadata' => [
                'campaign_id' => (string) $campaign->id,
                'user_id' => (string) $user->id,
                'amount_cents' => (string) $amountCents,
                'is_anonymous' => $isAnonymous ? '1' : '0',
            ],
            'success_url' => route('campaigns.contributions.complete', $campaign->id).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl.'?payment=cancelled',
        ]);

        return (string) $session->url;
    }

    /**
     * Fetch a Checkout Session from Stripe and normalise it.
     */
    public function retrieveSession(string $sessionId): StripeCheckoutSession
    {
        $this->configure();

        return $this->mapSession(Session::retrieve($sessionId));
    }

    /**
     * Settle a paid Checkout Session from either the return URL or the webhook.
     */
    public function settle(StripeCheckoutSession $session): ?StripeCheckoutOutcome
    {
        if (! $session->isPaid() || $session->campaignId === null || $session->userId === null) {
            return null;
        }

        $paymentIntentId = $session->paymentIntentId;
        $campaignOwnerId = null;
        $outcome = DB::transaction(function () use ($session, $paymentIntentId, &$campaignOwnerId): StripeCheckoutOutcome {
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            }

            // Serialize the two confirmation paths even if the campaign was deleted.
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['stripe-checkout:'.$paymentIntentId]);

            if (MonetaryContribution::where('stripe_transaction_id', $paymentIntentId)->exists()) {
                return StripeCheckoutOutcome::AlreadyRecorded;
            }

            // Keep the refund decision even if the campaign later reopens or
            // Stripe is temporarily unreachable.
            if (DB::table('stripe_checkout_refund')->where('payment_intent_id', $paymentIntentId)->exists()) {
                return StripeCheckoutOutcome::RefundRequested;
            }

            $campaign = Campaign::query()->lockForUpdate()->find($session->campaignId);
            $user = User::query()->sharedLock()->find($session->userId);

            if (! $campaign?->canAcceptContributions() || $user === null
                || Gate::forUser($user)->denies('create', [Contribution::class, $campaign])) {
                DB::table('stripe_checkout_refund')->insert(['payment_intent_id' => $paymentIntentId]);

                return StripeCheckoutOutcome::RefundRequested;
            }

            $contribution = Contribution::create([
                'date' => now(),
                'is_anonymous' => $session->isAnonymous,
                'is_valid' => true,
                'user_id' => $user->id,
                'campaign_id' => $campaign->id,
            ]);

            MonetaryContribution::create([
                'id' => $contribution->id,
                'amount' => $session->amountTotal / 100,
                'stripe_transaction_id' => $paymentIntentId,
            ]);

            $campaignOwnerId = (int) $campaign->user_id;

            return StripeCheckoutOutcome::Recorded;
        }, 3);

        // US48: the notification e-mail leaves the process over SMTP, so it must
        // run after the transaction commits. Sending it inside the transaction
        // left the connection idle and the database killed it, which is how the
        // confirmation used to fail in production.
        if ($outcome === StripeCheckoutOutcome::Recorded && $campaignOwnerId !== null) {
            NotificationDispatcher::dispatch('contribution', $campaignOwnerId, $session->campaignId);
        }

        if ($outcome === StripeCheckoutOutcome::RefundRequested) {
            $pendingRefund = DB::table('stripe_checkout_refund')
                ->where('payment_intent_id', $paymentIntentId)
                ->whereNull('requested_at');

            if ($pendingRefund->exists()) {
                $this->requestRefund($paymentIntentId);
                $pendingRefund->update(['requested_at' => now()]);
            }
        }

        return $outcome;
    }

    /**
     * Request a full refund. Let errors reach the webhook so Stripe retries.
     */
    public function requestRefund(string $paymentIntentId): void
    {
        $this->configure();

        try {
            $refund = Refund::create(
                ['payment_intent' => $paymentIntentId],
                ['idempotency_key' => 'contribution-refund:'.$paymentIntentId],
            );
        } catch (InvalidRequestException $exception) {
            // A retry can outlive Stripe's idempotency key.
            if ($exception->getStripeCode() === 'charge_already_refunded') {
                return;
            }

            throw $exception;
        }

        if (! in_array($refund->status, [Refund::STATUS_SUCCEEDED, Refund::STATUS_PENDING], true)) {
            throw new RuntimeException('Stripe did not accept the contribution refund for '.$paymentIntentId);
        }
    }

    /**
     * Convert a Stripe Checkout Session (or the object embedded in a webhook
     * event) into our value object.
     */
    public function mapSession(object $session): StripeCheckoutSession
    {
        $paymentIntent = $session->payment_intent ?? null;

        if (is_object($paymentIntent)) {
            $paymentIntent = $paymentIntent->id ?? null;
        }

        $metadata = $session->metadata ?? null;

        return new StripeCheckoutSession(
            id: (string) ($session->id ?? ''),
            paymentStatus: (string) ($session->payment_status ?? 'unpaid'),
            amountTotal: (int) ($session->amount_total ?? 0),
            paymentIntentId: $paymentIntent === null ? null : (string) $paymentIntent,
            campaignId: $this->intOrNull($this->metadataValue($metadata, 'campaign_id')),
            userId: $this->intOrNull($this->metadataValue($metadata, 'user_id')),
            isAnonymous: $this->metadataValue($metadata, 'is_anonymous') === '1',
        );
    }

    private function configure(): void
    {
        $secret = (string) config('services.stripe.secret');

        if ($secret === '') {
            throw new RuntimeException('Stripe is not configured: set STRIPE_SECRET in the environment.');
        }

        Stripe::setApiKey($secret);
    }

    private function currency(): string
    {
        return (string) config('services.stripe.currency', 'eur');
    }

    private function metadataValue(mixed $metadata, string $key): ?string
    {
        if ($metadata === null) {
            return null;
        }

        $value = is_array($metadata)
            ? ($metadata[$key] ?? null)
            : ($metadata->{$key} ?? null);

        return $value === null ? null : (string) $value;
    }

    private function intOrNull(?string $value): ?int
    {
        if ($value === null || $value === '' || ! ctype_digit($value)) {
            return null;
        }

        return (int) $value;
    }
}
