-- US47: keep refund decisions even when the related campaign is deleted.
-- Safe to apply to an existing schema with its PostgreSQL search_path set.
CREATE TABLE IF NOT EXISTS stripe_checkout_refund (
    payment_intent_id TEXT PRIMARY KEY,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    requested_at      TIMESTAMPTZ
);
