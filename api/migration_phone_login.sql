-- ============================================================
-- Run this ONCE in phpMyAdmin -> SQL tab. Switches login from
-- email to phone number (drops the email column, makes phone
-- required and unique). Your existing account and its saved
-- address are kept.
-- ============================================================

ALTER TABLE users DROP INDEX uniq_email;
ALTER TABLE users DROP COLUMN email;
ALTER TABLE users MODIFY phone VARCHAR(20) NOT NULL;
ALTER TABLE users ADD UNIQUE KEY uniq_phone (phone);
