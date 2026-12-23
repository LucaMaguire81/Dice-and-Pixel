-----------------------------------------
-- Dice & Pixel - Database population script
-- LBAW 2026/27 - Group 2644
--
-- A6: sample data for testing.
-----------------------------------------

TRUNCATE TABLE account_appeal, follow, media, notification, report, campaign_update, comment,
               non_monetary_contribution, monetary_contribution, contribution,
               campaign, category, administrator, users
RESTART IDENTITY CASCADE;

-- Test credentials (all password-based accounts use the password: password123).
-- The hashes below are real bcrypt (cost 12) hashes of that password.
INSERT INTO users (id, name, email, photo, contact_details, password_hash, google_id, created_at, status) VALUES
(1, 'Admin', 'admin@diceandpixel.pt', NULL, NULL, '$2y$12$js34jdx1nEovQxGfbn2NI.gu5uyNBktl5Bc5HNg6L7QjskbZWlelm', NULL, now(), 'active'),
(2, 'Creator One', 'creator1@diceandpixel.pt', NULL, NULL, '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now(), 'active'),
(3, 'Creator Two', 'creator2@diceandpixel.pt', NULL, NULL, '$2y$12$.HExx3/BMZ5EikSFpUfMq.nr9Zx3fUNgUvPPnHMQB4MaBAzDbymJG', NULL, now(), 'active'),
(4, 'Backer', 'backer@diceandpixel.pt', NULL, NULL, '$2y$12$kRoLnwibOlRAb9b3LBtb0ew5Qgly6ro1.E0aevsY1ylTjT0CEryyS', NULL, now(), 'active'),
(5, 'Google User', 'google@diceandpixel.pt', NULL, NULL, NULL, 'google-123', now(), 'active');

INSERT INTO administrator (id, permissions) VALUES
(1, 'full');

INSERT INTO category (id, name, description, administrator_id) VALUES
(1, 'Video Game', 'Video game projects', 1),
(2, 'Board Game', 'Board game projects', 1);

INSERT INTO campaign (id, title, description, goal, deadline, status, created_at, is_opening_fee_paid, category_id, user_id) VALUES
(1, 'Neon Depths', 'A pixel art platformer.', 20000, now() + interval '90 days', 'active', now(), TRUE, 1, 2),
(2, 'Mythic Forge', 'A cooperative board game.', 10000, now() + interval '60 days', 'active', now(), TRUE, 2, 3);

INSERT INTO campaign (id, title, description, goal, deadline, status, created_at, is_opening_fee_paid, is_platform_official, category_id, user_id) VALUES
(3, 'Support Dice & Pixel', 'Support Dice & Pixel through our official community campaign. Every donation counts toward global and personal visual milestones on this page.', 10000, now() + interval '365 days', 'active', now() - interval '60 days', TRUE, TRUE, 1, 1);

INSERT INTO contribution (id, date, is_anonymous, is_valid, user_id, campaign_id) VALUES
(1, now(), FALSE, TRUE, 4, 1),
(2, now(), FALSE, TRUE, 4, 1),
(3, now(), FALSE, TRUE, 5, 2);

INSERT INTO monetary_contribution (id, amount, stripe_transaction_id) VALUES
(1, 500, 'pi_1001'),
(3, 250, 'pi_1002');

INSERT INTO non_monetary_contribution (id, type) VALUES
(2, 'like');

INSERT INTO comment (id, content, date, campaign_id, user_id) VALUES
(1, 'Looks great!', now(), 1, 4),
(2, 'I backed this.', now(), 2, 4);

INSERT INTO campaign_update (id, title, content, date, campaign_id) VALUES
(1, 'First milestone', 'The prototype is ready.', now(), 1);

INSERT INTO report (id, reason, date, status, campaign_id, user_id) VALUES
(1, 'The campaign page has misleading information.', now(), 'pending', 2, 5);

INSERT INTO notification (id, date, is_read, type, user_id, campaign_id) VALUES
(1, now(), FALSE, 'contribution', 2, 1),
(2, now(), FALSE, 'comment', 3, 2);

INSERT INTO media (id, url, type, campaign_id, user_id, administrator_id) VALUES
(1, '/storage/demo/neon.png', 'image', 1, 2, NULL),
(2, '/storage/demo/mythic.mp4', 'video', 2, 3, 1);

INSERT INTO follow (user_id, campaign_id, followed_at) VALUES
(4, 1, now()),
(5, 1, now());

SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('category', 'id'), (SELECT MAX(id) FROM category));
SELECT setval(pg_get_serial_sequence('campaign', 'id'), (SELECT MAX(id) FROM campaign));
SELECT setval(pg_get_serial_sequence('contribution', 'id'), (SELECT MAX(id) FROM contribution));
SELECT setval(pg_get_serial_sequence('comment', 'id'), (SELECT MAX(id) FROM comment));
SELECT setval(pg_get_serial_sequence('campaign_update', 'id'), (SELECT MAX(id) FROM campaign_update));
SELECT setval(pg_get_serial_sequence('report', 'id'), (SELECT MAX(id) FROM report));
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));
SELECT setval(pg_get_serial_sequence('media', 'id'), (SELECT MAX(id) FROM media));
