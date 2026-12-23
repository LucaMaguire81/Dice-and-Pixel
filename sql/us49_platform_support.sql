-- Upgrade an existing Dice & Pixel schema. Set search_path to the app schema.
BEGIN;

ALTER TABLE users ADD COLUMN IF NOT EXISTS equipped_platform_tier TEXT;
ALTER TABLE campaign ADD COLUMN IF NOT EXISTS is_platform_official BOOLEAN NOT NULL DEFAULT FALSE;

CREATE UNIQUE INDEX IF NOT EXISTS campaign_platform_official_uk
    ON campaign (is_platform_official)
    WHERE is_platform_official;

INSERT INTO campaign (
    title, description, goal, deadline, status, is_opening_fee_paid,
    is_platform_official, category_id, user_id
)
SELECT
    'Support Dice & Pixel',
    'Support Dice & Pixel through our official community campaign. Every donation counts toward global and personal visual milestones on this page.',
    10000, now() + interval '365 days', 'active', TRUE, TRUE, category.id, administrator.id
FROM administrator
JOIN users ON users.id = administrator.id AND users.status = 'active'
CROSS JOIN category
WHERE NOT EXISTS (SELECT 1 FROM campaign WHERE is_platform_official)
ORDER BY administrator.id, category.id
LIMIT 1
ON CONFLICT (is_platform_official) WHERE is_platform_official DO NOTHING;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM campaign WHERE is_platform_official) THEN
        RAISE EXCEPTION 'Platform support requires an active administrator and an existing category.';
    END IF;
END $$;

COMMIT;
