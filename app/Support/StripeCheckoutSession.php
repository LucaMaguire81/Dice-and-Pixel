<?php

namespace App\Support;

/**
 * US47: the subset of a Stripe Checkout Session that the application needs.
 *
 * Keeping our own value object (instead of passing the Stripe SDK object
 * around) makes the checkout flow easy to fake in tests without any network
 * access.
 */
final class StripeCheckoutSession
{
    public function __construct(
        public readonly string $id,
        public readonly string $paymentStatus,
        public readonly int $amountTotal,
        public readonly ?string $paymentIntentId,
        public readonly ?int $campaignId,
        public readonly ?int $userId,
        public readonly bool $isAnonymous,
    ) {}

    /**
     * A session is only accepted when Stripe says it was paid and it carries
     * the payment intent id used as the transaction reference.
     */
    public function isPaid(): bool
    {
        return $this->paymentStatus === 'paid'
            && $this->amountTotal > 0
            && $this->paymentIntentId !== null
            && $this->paymentIntentId !== '';
    }
}
