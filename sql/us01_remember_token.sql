-- US01 / US03: remember-me cookie support on databases created before the column
-- existed. A6 create scripts already include it, so this file is only needed on
-- older installations. It is safe to run more than once.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS remember_token TEXT;
