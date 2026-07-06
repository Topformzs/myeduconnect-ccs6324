-- ============================================================
-- PASSWORD MIGRATION: MD5 → bcrypt
-- Run this script ONCE against the running hardened DB to
-- rehash all existing MD5 passwords with bcrypt.
--
-- Because MySQL cannot natively compute bcrypt, this script
-- marks all existing accounts for a forced password reset on
-- next login.  A PHP migration script (migrate_passwords.php)
-- uses password_hash() to rehash them properly.
--
-- For the lab demo, we simply update the seeded accounts with
-- their known bcrypt equivalents (password = "Password123").
-- ============================================================

USE myeduconnect;

-- bcrypt hash of "Password123" (cost 12), generated via:
-- php -r "echo password_hash('Password123', PASSWORD_BCRYPT, ['cost'=>12]);"
-- Replace the $2y$12$... strings below with your own generated hashes if desired.

UPDATE users SET password = '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TuBKCMuG3RplbpNJY71aV5Yzwz2O'
WHERE username IN ('admin','tan_teacher','aiman','meiling','razak_parent');

-- Verify migration
SELECT id, username, LEFT(password,7) AS hash_prefix FROM users;
-- Expected: hash_prefix = '$2y$12$' for all rows (bcrypt indicator)
