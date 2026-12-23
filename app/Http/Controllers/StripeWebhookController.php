<?php

namespace App\Http\Controllers;

use App\Services\StripeCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;

/**
 * US47: Stripe calls this endpoint after Checkout.
 *
 * The route is public (no session) and exempt from CSRF; authenticity comes
 * from the Stripe signature, verified against STRIPE_WEBHOOK_SECRET. This is
 * the fallback for settling a paid session when users do not return.
 */
class StripeWebhookController extends Controller
{
    public function __construct(private readonly StripeCheckoutService $stripeCheckout) {}

    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            return response()->json(['message' => 'The webhook secret is not configured.'], 500);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature', ''),
                $secret,
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            // Idempotent: the return URL and the webhook may both arrive.
            $this->stripeCheckout->settle($this->stripeCheckout->mapSession($event->data->object));
        }

        return response()->json(['received' => true]);
    }
}
