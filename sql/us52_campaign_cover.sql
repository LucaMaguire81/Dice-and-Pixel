-- Upgrade an existing Dice & Pixel schema. Set search_path to the app schema.
ALTER TABLE campaign ADD COLUMN IF NOT EXISTS cover_path TEXT;
