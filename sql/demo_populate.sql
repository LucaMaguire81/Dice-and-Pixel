-----------------------------------------
-- Dice & Pixel - demo population script
-- LBAW 2026/27 - Group 2644
--
-- Richer data used by the automated tests and the local prototype demo.
--
-- Run from the project root with:
--   docker exec -i -e PGOPTIONS='-c search_path=lbaw2644,public' \
--     lbaw2644-postgres-1 psql -U postgres -d postgres -v ON_ERROR_STOP=1 \
--     < sql/demo_populate.sql
--
-- All password-based demo accounts use the password: password123
-----------------------------------------

TRUNCATE TABLE account_appeal, password_reset_tokens, follow, media, notification, report,
               campaign_update, comment, non_monetary_contribution,
               monetary_contribution, contribution, campaign, category,
               administrator, users
RESTART IDENTITY CASCADE;

-- Older campaigns below need deadlines in the past. The deadline guard is
-- disabled only while this script runs and re-enabled before it finishes.
ALTER TABLE campaign DISABLE TRIGGER campaign_deadline_guard;

-----------------------------------------
-- Users
-----------------------------------------

INSERT INTO users (id, name, email, photo, contact_details, password_hash, google_id, created_at, status) VALUES
(1, 'Admin', 'admin@diceandpixel.pt', NULL, NULL, '$2y$12$js34jdx1nEovQxGfbn2NI.gu5uyNBktl5Bc5HNg6L7QjskbZWlelm', NULL, now() - interval '180 days', 'active'),
(2, 'Creator One', 'creator1@diceandpixel.pt', NULL, '@creatorone', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '150 days', 'active'),
(3, 'Creator Two', 'creator2@diceandpixel.pt', NULL, '@creatortwo', '$2y$12$.HExx3/BMZ5EikSFpUfMq.nr9Zx3fUNgUvPPnHMQB4MaBAzDbymJG', NULL, now() - interval '145 days', 'active'),
(4, 'Backer', 'backer@diceandpixel.pt', NULL, '@backer', '$2y$12$kRoLnwibOlRAb9b3LBtb0ew5Qgly6ro1.E0aevsY1ylTjT0CEryyS', NULL, now() - interval '120 days', 'active'),
(5, 'Google User', 'google@diceandpixel.pt', NULL, NULL, NULL, 'google-123', now() - interval '110 days', 'active'),
(6, 'Nova Studio', 'nova@diceandpixel.pt', NULL, '@novastudio', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '100 days', 'active'),
(7, 'Pixel Smith', 'pixel@diceandpixel.pt', NULL, '@pixelsmith', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '95 days', 'active'),
(8, 'Tabletop Guild', 'tabletop@diceandpixel.pt', NULL, '@tabletopguild', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '90 days', 'active'),
(9, 'Ana Backer', 'ana@diceandpixel.pt', NULL, '@anabacks', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '80 days', 'active'),
(10, 'Rui Backer', 'rui@diceandpixel.pt', NULL, '@ruibacks', '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '75 days', 'active'),
(11, 'Suspended User', 'suspended@diceandpixel.pt', NULL, NULL, '$2y$12$fEz/A6dnU2dwe3PR1lrCCO0qQh9gunI2SAp.jVW/PuzTgFZhVmvV2', NULL, now() - interval '60 days', 'suspended');

INSERT INTO administrator (id, permissions) VALUES
(1, 'full');

-----------------------------------------
-- Categories
-----------------------------------------

INSERT INTO category (id, name, description, administrator_id) VALUES
(1, 'Video Game', 'Action, adventure and independent video games.', 1),
(2, 'Board Game', 'Tabletop, card and board game projects.', 1),
(3, 'Role-playing', 'Narrative RPGs and tabletop adventures.', 1),
(4, 'Strategy', 'Tactical, turn-based and grand strategy games.', 1),
(5, 'Simulation', 'Simulation, management and cozy games.', 1),
(6, 'Horror', 'Horror and suspense experiences for brave players.', 1);

-----------------------------------------
-- Campaigns
-----------------------------------------

INSERT INTO campaign (id, title, description, goal, deadline, status, created_at, is_opening_fee_paid, category_id, user_id) VALUES
(1, 'Neon Depths', 'A pixel art platformer about diving into a flooded cyberpunk city, recovering lost memories and outrunning the city''s security drones.', 20000, now() + interval '90 days', 'active', now() - interval '10 days', TRUE, 1, 2),
(2, 'Mythic Forge', 'A cooperative board game where rival smiths forge legendary weapons, bargain with gods and race to complete the final relic before the forge collapses.', 10000, now() + interval '60 days', 'active', now() - interval '15 days', TRUE, 2, 3),
(3, 'Starfall Tactics', 'A turn-based strategy game set in a collapsing galaxy. Command a ragtag fleet, salvage abandoned tech and decide which worlds are worth saving.', 15000, now() + interval '45 days', 'active', now() - interval '8 days', TRUE, 4, 6),
(4, 'Pixel Harvest', 'A cozy farming simulation with hand-drawn pixel art, seasonal festivals, quirky neighbours and a mysterious orchard that grows memories.', 8000, now() + interval '30 days', 'active', now() - interval '20 days', TRUE, 5, 7),
(5, 'Emberfall RPG', 'A narrative role-playing game about a caravan crossing a dying empire. Every companion has a secret, and every campfire conversation changes the ending.', 12000, now() + interval '75 days', 'active', now() - interval '5 days', TRUE, 3, 8),
(6, 'Nightmare Circuit', 'A fast-paced horror racing game where the track rewrites itself, the pit crew is not human and finishing the race may not be the way out.', 6000, now() + interval '10 days', 'active', now() - interval '25 days', TRUE, 6, 6),
(7, 'Dungeon Delvers', 'A lighthearted dungeon-crawling board game for one to five players. Build the dungeon as you explore it and betray your friends at the worst possible moment.', 9000, now() + interval '5 days', 'active', now() - interval '30 days', TRUE, 2, 8),
(8, 'Shattered Sky', 'An open-world RPG set on floating islands after the sky itself cracked. Glide between ruins, broker peace between factions and uncover what fell from above.', 5000, now() + interval '120 days', 'active', now() - interval '2 days', TRUE, 3, 7),
(9, 'Retro Racer', 'A love letter to 16-bit arcade racing: chunky sprites, impossible shortcuts, a synthwave soundtrack and a garage full of ridiculous cars.', 7000, now() + interval '40 days', 'active', now() - interval '12 days', TRUE, 1, 6),
(10, 'Cozy Caverns', 'A gentle cave-management game about turning a damp hole in the ground into a home for lost creatures, mushroom farms and very small libraries.', 4500, now() + interval '20 days', 'active', now() - interval '18 days', TRUE, 5, 8),
(11, 'Ironclad', 'A tactical deck-building game about defending a besieged fortress with steam-powered machines, stubborn engineers and increasingly desperate plans.', 11000, now() + interval '15 days', 'active', now() - interval '22 days', TRUE, 4, 7),
(12, 'Moonlit Manor', 'A gothic horror adventure in which you restore a haunted manor while negotiating with the spirits who refuse to leave.', 8500, now() + interval '70 days', 'active', now() - interval '7 days', TRUE, 6, 6),
(13, 'Lost Prototype', 'An early prototype that was archived after the team changed direction. Kept here to demonstrate the archived state.', 3000, now() + interval '50 days', 'archived', now() - interval '40 days', TRUE, 1, 2),
(14, 'Pixel Arena', 'A completed arena battler that reached its goal and shipped to backers. Shown in the catalogue as a successful campaign.', 4000, now() - interval '10 days', 'successful', now() - interval '100 days', TRUE, 1, 3),
(15, 'Buggy Build', 'A campaign that did not reach its funding goal before the deadline. Kept for the unsuccessful filter.', 9000, now() - interval '5 days', 'unsuccessful', now() - interval '95 days', TRUE, 4, 7),
(16, 'Shadows of Elm', 'A suspended campaign retained for moderation demos. Its contributions remain visible in histories but are marked invalid.', 6000, now() + interval '35 days', 'suspended', now() - interval '50 days', TRUE, 6, 8);

INSERT INTO campaign (id, title, description, goal, deadline, status, created_at, is_opening_fee_paid, is_platform_official, category_id, user_id) VALUES
(17, 'Support Dice & Pixel', 'Support Dice & Pixel through our official community campaign. Every donation counts toward global and personal visual milestones on this page.', 10000, now() + interval '365 days', 'active', now() - interval '60 days', TRUE, TRUE, 1, 1);

-----------------------------------------
-- Contributions
-----------------------------------------

INSERT INTO contribution (id, date, is_anonymous, is_valid, user_id, campaign_id) VALUES
(1, now() - interval '9 days', FALSE, TRUE, 4, 1),
(2, now() - interval '8 days', FALSE, TRUE, 4, 1),
(3, now() - interval '14 days', FALSE, TRUE, 5, 2),
(4, now() - interval '7 days', FALSE, TRUE, 9, 1),
(5, now() - interval '6 days', TRUE, TRUE, 10, 1),
(6, now() - interval '6 days', FALSE, TRUE, 5, 1),
(7, now() - interval '5 days', FALSE, TRUE, 9, 1),
(8, now() - interval '12 days', FALSE, TRUE, 4, 2),
(9, now() - interval '10 days', TRUE, TRUE, 9, 2),
(10, now() - interval '9 days', FALSE, TRUE, 10, 2),
(11, now() - interval '7 days', FALSE, TRUE, 4, 3),
(12, now() - interval '6 days', FALSE, TRUE, 9, 3),
(13, now() - interval '5 days', FALSE, TRUE, 10, 3),
(14, now() - interval '4 days', FALSE, TRUE, 10, 4),
(15, now() - interval '6 days', FALSE, TRUE, 4, 5),
(16, now() - interval '5 days', TRUE, TRUE, 9, 5),
(17, now() - interval '4 days', FALSE, TRUE, 10, 6),
(18, now() - interval '3 days', FALSE, TRUE, 4, 6),
(19, now() - interval '9 days', FALSE, TRUE, 4, 7),
(20, now() - interval '2 days', FALSE, TRUE, 9, 8),
(21, now() - interval '3 days', FALSE, TRUE, 10, 9),
(22, now() - interval '2 days', FALSE, TRUE, 4, 10),
(23, now() - interval '5 days', FALSE, TRUE, 9, 11),
(24, now() - interval '1 day', FALSE, TRUE, 10, 12),
(25, now() - interval '30 days', FALSE, TRUE, 4, 14),
(26, now() - interval '25 days', FALSE, TRUE, 9, 14),
(27, now() - interval '20 days', FALSE, TRUE, 10, 15),
(28, now() - interval '15 days', FALSE, FALSE, 4, 16),
(29, now() - interval '14 days', FALSE, FALSE, 9, 16),
(30, now() - interval '35 days', FALSE, TRUE, 10, 13),
(31, now() - interval '8 days', FALSE, TRUE, 9, 7),
(32, now() - interval '2 days', FALSE, TRUE, 4, 9),
(33, now() - interval '1 day', FALSE, TRUE, 10, 8),
(34, now() - interval '4 days', FALSE, TRUE, 5, 5),
(35, now() - interval '1 day', FALSE, TRUE, 9, 10);

INSERT INTO monetary_contribution (id, amount, stripe_transaction_id) VALUES
(1, 500.00, 'pi_1001'),
(3, 250.00, 'pi_1002'),
(4, 250.00, 'pi_1003'),
(5, 100.00, 'pi_1004'),
(8, 300.00, 'pi_1005'),
(9, 150.00, 'pi_1006'),
(11, 5000.00, 'pi_1007'),
(12, 2500.00, 'pi_1008'),
(14, 4000.00, 'pi_1009'),
(15, 3000.00, 'pi_1010'),
(16, 2000.00, 'pi_1011'),
(17, 5500.00, 'pi_1012'),
(18, 500.00, 'pi_1013'),
(19, 9000.00, 'pi_1014'),
(20, 1000.00, 'pi_1015'),
(21, 3500.00, 'pi_1016'),
(22, 2000.00, 'pi_1017'),
(23, 8000.00, 'pi_1018'),
(24, 3000.00, 'pi_1019'),
(25, 2500.00, 'pi_1020'),
(26, 1500.00, 'pi_1021'),
(27, 2000.00, 'pi_1022'),
(28, 3000.00, 'pi_1023'),
(30, 1200.00, 'pi_1024'),
(35, 500.00, 'pi_1025');

INSERT INTO non_monetary_contribution (id, type) VALUES
(2, 'like'),
(6, 'socialSupport'),
(7, 'like'),
(10, 'socialSupport'),
(13, 'like'),
(29, 'like'),
(31, 'socialSupport'),
(32, 'like'),
(33, 'socialSupport'),
(34, 'like');

-----------------------------------------
-- Comments
-----------------------------------------

INSERT INTO comment (id, content, date, campaign_id, user_id) VALUES
(1, 'Looks great! The pixel art really stands out.', now() - interval '9 days', 1, 4),
(2, 'I backed this on day one. The rulebook previews are excellent.', now() - interval '12 days', 2, 4),
(3, 'The atmosphere in the trailer is incredible.', now() - interval '7 days', 1, 9),
(4, 'Will there be a co-op mode for the campaign?', now() - interval '8 days', 2, 4),
(5, 'The fleet customization sounds exactly like my kind of game.', now() - interval '5 days', 3, 10),
(6, 'That soundtrack sample lives rent-free in my head now.', now() - interval '4 days', 5, 4),
(7, 'Can I wishlist this somewhere while the campaign runs?', now() - interval '3 days', 4, 9),
(8, 'This looks like my next obsession. The art direction is perfect.', now() - interval '2 days', 6, 10),
(9, 'Is there still time to join the final playtest?', now() - interval '1 day', 7, 4),
(10, 'Loved the latest update. The stretch goal reveal was great.', now() - interval '4 days', 1, 5);

-----------------------------------------
-- Campaign updates
-----------------------------------------

INSERT INTO campaign_update (id, title, content, date, campaign_id) VALUES
(1, 'First milestone', 'The prototype is ready and the first playable area is now in testing.', now() - interval '9 days', 1),
(2, 'Stretch goal announced', 'We reached 850 EUR and unlocked the soundtrack stretch goal. Thank you!', now() - interval '5 days', 1),
(3, 'Concept art reveal', 'Meet the crew of the Starfall and the three factions competing for the last habitable worlds.', now() - interval '3 days', 3),
(4, 'Farming demo live', 'A short demo of the spring season is available for backers, including the orchard.', now() - interval '2 days', 4),
(5, 'Combat prototype', 'Our turn-based combat prototype is playable. We are testing pacing and companion abilities.', now() - interval '1 day', 5),
(6, 'Demo weekend', 'The Nightmare Circuit demo is open this weekend. Bring spare nerves.', now() - interval '4 days', 6),
(7, 'Rulebook preview', 'The first 24 pages of the rulebook are ready for backer feedback.', now() - interval '6 days', 2),
(8, 'Final playtest', 'We are running the final playtest for Dungeon Delvers. Five seats left.', now() - interval '1 day', 7),
(9, 'Worldbuilding update', 'A new region has been added to the map, along with its weather system.', now() - interval '2 days', 8),
(10, 'New track preview', 'A new synthwave track is now available on the campaign page.', now() - interval '3 days', 9);

-----------------------------------------
-- Reports
-----------------------------------------

INSERT INTO report (id, reason, date, status, campaign_id, user_id) VALUES
(1, 'The campaign page has misleading information.', now() - interval '3 days', 'pending', 2, 5),
(2, 'The campaign promises features that do not exist in the demo.', now() - interval '2 days', 'pending', 15, 4),
(3, 'The artwork appears to be copied from another project.', now() - interval '1 day', 'pending', 6, 9),
(4, 'This campaign looks like a duplicate of an earlier project.', now() - interval '20 days', 'reviewed', 13, 10),
(5, 'Reported by mistake. The campaign looks fine.', now() - interval '10 days', 'dismissed', 16, 4);

-----------------------------------------
-- Notifications
-----------------------------------------

INSERT INTO notification (id, date, is_read, type, user_id, campaign_id) VALUES
(1, now() - interval '9 days', FALSE, 'contribution', 2, 1),
(2, now() - interval '8 days', FALSE, 'comment', 3, 2),
(3, now() - interval '5 days', FALSE, 'campaignUpdate', 2, 1),
(4, now() - interval '6 days', TRUE, 'campaignUpdate', 3, 2),
(5, now() - interval '4 days', FALSE, 'campaignStatus', 4, 3),
(6, now() - interval '5 days', FALSE, 'contribution', 9, 5),
(7, now() - interval '4 days', FALSE, 'comment', 10, 6),
(8, now() - interval '5 days', TRUE, 'campaignUpdate', 4, 1),
(9, now() - interval '2 days', FALSE, 'report', 1, NULL),
(10, now() - interval '7 days', FALSE, 'contribution', 8, 3),
(11, now() - interval '30 days', TRUE, 'campaignStatus', 4, 14);

-----------------------------------------
-- Media
-----------------------------------------

INSERT INTO media (id, url, type, campaign_id, user_id, administrator_id) VALUES
(1, '/storage/demo/neon.png', 'image', 1, 2, NULL),
(2, '/storage/demo/mythic.mp4', 'video', 2, 3, 1),
(3, '/storage/demo/starfall.png', 'image', 3, 6, NULL),
(4, '/storage/demo/pixel-harvest.png', 'image', 4, 7, NULL),
(5, '/storage/demo/emberfall-rules.pdf', 'file', 5, 8, NULL),
(6, '/storage/demo/nightmare-circuit.mp4', 'video', 6, 6, NULL);

-----------------------------------------
-- Generated campaign covers and media
-----------------------------------------

-- The ownership guard trusts the admin session flag for these scripted
-- cover assignments, so enable it just for this section.
SET app.is_admin = 'true';

UPDATE campaign SET cover_path = 'demo/campaigns/1/covers/cover-888527.png' WHERE id = 1;
UPDATE campaign SET cover_path = 'demo/campaigns/2/covers/cover-005369.png' WHERE id = 2;
UPDATE campaign SET cover_path = 'demo/campaigns/3/covers/cover-652489.png' WHERE id = 3;
UPDATE campaign SET cover_path = 'demo/campaigns/4/covers/cover-806274.png' WHERE id = 4;
UPDATE campaign SET cover_path = 'demo/campaigns/5/covers/cover-095098.png' WHERE id = 5;
UPDATE campaign SET cover_path = 'demo/campaigns/6/covers/cover-209810.png' WHERE id = 6;
UPDATE campaign SET cover_path = 'demo/campaigns/7/covers/cover-298725.png' WHERE id = 7;
UPDATE campaign SET cover_path = 'demo/campaigns/8/covers/cover-900689.png' WHERE id = 8;
UPDATE campaign SET cover_path = 'demo/campaigns/9/covers/cover-091460.png' WHERE id = 9;
UPDATE campaign SET cover_path = 'demo/campaigns/10/covers/cover-145854.png' WHERE id = 10;
UPDATE campaign SET cover_path = 'demo/campaigns/11/covers/cover-806433.png' WHERE id = 11;
UPDATE campaign SET cover_path = 'demo/campaigns/12/covers/cover-027985.png' WHERE id = 12;
UPDATE campaign SET cover_path = 'demo/campaigns/13/covers/cover-301605.png' WHERE id = 13;
UPDATE campaign SET cover_path = 'demo/campaigns/14/covers/cover-240391.png' WHERE id = 14;
UPDATE campaign SET cover_path = 'demo/campaigns/15/covers/cover-326892.png' WHERE id = 15;
UPDATE campaign SET cover_path = 'demo/campaigns/16/covers/cover-213366.png' WHERE id = 16;
UPDATE campaign SET cover_path = 'demo/campaigns/17/covers/cover-880796.png' WHERE id = 17;

SET app.is_admin = 'false';

INSERT INTO media (id, url, type, campaign_id, user_id, administrator_id) VALUES
(7, 'demo/campaigns/1/screenshot-1.png', 'image', 1, 2, NULL),
(8, 'demo/campaigns/1/screenshot-2.png', 'image', 1, 2, NULL),
(9, 'demo/campaigns/1/press-kit.pdf', 'file', 1, 2, NULL),
(10, 'demo/campaigns/2/screenshot-1.png', 'image', 2, 3, NULL),
(11, 'demo/campaigns/2/screenshot-2.png', 'image', 2, 3, NULL),
(12, 'demo/campaigns/2/press-kit.pdf', 'file', 2, 3, NULL),
(13, 'demo/campaigns/2/trailer.mp4', 'video', 2, 3, NULL),
(14, 'demo/campaigns/3/screenshot-1.png', 'image', 3, 6, NULL),
(15, 'demo/campaigns/3/screenshot-2.png', 'image', 3, 6, NULL),
(16, 'demo/campaigns/3/press-kit.pdf', 'file', 3, 6, NULL),
(17, 'demo/campaigns/4/screenshot-1.png', 'image', 4, 7, NULL),
(18, 'demo/campaigns/4/screenshot-2.png', 'image', 4, 7, NULL),
(19, 'demo/campaigns/4/press-kit.pdf', 'file', 4, 7, NULL),
(20, 'demo/campaigns/4/trailer.mp4', 'video', 4, 7, NULL),
(21, 'demo/campaigns/5/screenshot-1.png', 'image', 5, 8, NULL),
(22, 'demo/campaigns/5/screenshot-2.png', 'image', 5, 8, NULL),
(23, 'demo/campaigns/5/press-kit.pdf', 'file', 5, 8, NULL),
(24, 'demo/campaigns/6/screenshot-1.png', 'image', 6, 6, NULL),
(25, 'demo/campaigns/6/screenshot-2.png', 'image', 6, 6, NULL),
(26, 'demo/campaigns/6/press-kit.pdf', 'file', 6, 6, NULL),
(27, 'demo/campaigns/6/trailer.mp4', 'video', 6, 6, NULL),
(28, 'demo/campaigns/7/screenshot-1.png', 'image', 7, 8, NULL),
(29, 'demo/campaigns/7/screenshot-2.png', 'image', 7, 8, NULL),
(30, 'demo/campaigns/7/press-kit.pdf', 'file', 7, 8, NULL),
(31, 'demo/campaigns/8/screenshot-1.png', 'image', 8, 7, NULL),
(32, 'demo/campaigns/8/screenshot-2.png', 'image', 8, 7, NULL),
(33, 'demo/campaigns/8/press-kit.pdf', 'file', 8, 7, NULL),
(34, 'demo/campaigns/8/trailer.mp4', 'video', 8, 7, NULL),
(35, 'demo/campaigns/9/screenshot-1.png', 'image', 9, 6, NULL),
(36, 'demo/campaigns/9/screenshot-2.png', 'image', 9, 6, NULL),
(37, 'demo/campaigns/9/press-kit.pdf', 'file', 9, 6, NULL),
(38, 'demo/campaigns/10/screenshot-1.png', 'image', 10, 8, NULL),
(39, 'demo/campaigns/10/screenshot-2.png', 'image', 10, 8, NULL),
(40, 'demo/campaigns/10/press-kit.pdf', 'file', 10, 8, NULL),
(41, 'demo/campaigns/10/trailer.mp4', 'video', 10, 8, NULL),
(42, 'demo/campaigns/11/screenshot-1.png', 'image', 11, 7, NULL),
(43, 'demo/campaigns/11/screenshot-2.png', 'image', 11, 7, NULL),
(44, 'demo/campaigns/11/press-kit.pdf', 'file', 11, 7, NULL),
(45, 'demo/campaigns/12/screenshot-1.png', 'image', 12, 6, NULL),
(46, 'demo/campaigns/12/screenshot-2.png', 'image', 12, 6, NULL),
(47, 'demo/campaigns/12/press-kit.pdf', 'file', 12, 6, NULL),
(48, 'demo/campaigns/12/trailer.mp4', 'video', 12, 6, NULL),
(49, 'demo/campaigns/13/screenshot-1.png', 'image', 13, 2, NULL),
(50, 'demo/campaigns/13/screenshot-2.png', 'image', 13, 2, NULL),
(51, 'demo/campaigns/13/press-kit.pdf', 'file', 13, 2, NULL),
(52, 'demo/campaigns/14/screenshot-1.png', 'image', 14, 3, NULL),
(53, 'demo/campaigns/14/screenshot-2.png', 'image', 14, 3, NULL),
(54, 'demo/campaigns/14/press-kit.pdf', 'file', 14, 3, NULL),
(55, 'demo/campaigns/14/trailer.mp4', 'video', 14, 3, NULL),
(56, 'demo/campaigns/15/screenshot-1.png', 'image', 15, 7, NULL),
(57, 'demo/campaigns/15/screenshot-2.png', 'image', 15, 7, NULL),
(58, 'demo/campaigns/15/press-kit.pdf', 'file', 15, 7, NULL),
(59, 'demo/campaigns/16/screenshot-1.png', 'image', 16, 8, NULL),
(60, 'demo/campaigns/16/screenshot-2.png', 'image', 16, 8, NULL),
(61, 'demo/campaigns/16/press-kit.pdf', 'file', 16, 8, NULL),
(62, 'demo/campaigns/16/trailer.mp4', 'video', 16, 8, NULL),
(63, 'demo/campaigns/17/screenshot-1.png', 'image', 17, 1, NULL),
(64, 'demo/campaigns/17/screenshot-2.png', 'image', 17, 1, NULL),
(65, 'demo/campaigns/17/press-kit.pdf', 'file', 17, 1, NULL);


-----------------------------------------
-- Follows
-----------------------------------------

INSERT INTO follow (user_id, campaign_id, followed_at) VALUES
(4, 1, now() - interval '9 days'),
(5, 1, now() - interval '8 days'),
(4, 2, now() - interval '12 days'),
(9, 1, now() - interval '7 days'),
(9, 3, now() - interval '6 days'),
(10, 4, now() - interval '4 days'),
(5, 6, now() - interval '5 days'),
(4, 7, now() - interval '9 days'),
(9, 5, now() - interval '6 days'),
(10, 8, now() - interval '2 days'),
(4, 9, now() - interval '3 days'),
(9, 10, now() - interval '2 days'),
(10, 5, now() - interval '5 days'),
(4, 11, now() - interval '5 days'),
(9, 12, now() - interval '1 day'),
(10, 3, now() - interval '5 days'),
(5, 2, now() - interval '12 days'),
(9, 6, now() - interval '4 days'),
(10, 1, now() - interval '6 days'),
(4, 5, now() - interval '6 days'),
(9, 7, now() - interval '8 days'),
(10, 6, now() - interval '4 days');

-----------------------------------------
-- Re-enable the deadline guard before committing
-----------------------------------------

ALTER TABLE campaign ENABLE TRIGGER campaign_deadline_guard;

SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('category', 'id'), (SELECT MAX(id) FROM category));
SELECT setval(pg_get_serial_sequence('campaign', 'id'), (SELECT MAX(id) FROM campaign));
SELECT setval(pg_get_serial_sequence('contribution', 'id'), (SELECT MAX(id) FROM contribution));
SELECT setval(pg_get_serial_sequence('comment', 'id'), (SELECT MAX(id) FROM comment));
SELECT setval(pg_get_serial_sequence('campaign_update', 'id'), (SELECT MAX(id) FROM campaign_update));
SELECT setval(pg_get_serial_sequence('report', 'id'), (SELECT MAX(id) FROM report));
SELECT setval(pg_get_serial_sequence('notification', 'id'), (SELECT MAX(id) FROM notification));
SELECT setval(pg_get_serial_sequence('media', 'id'), (SELECT MAX(id) FROM media));

