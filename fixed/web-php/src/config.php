<?php
// FIX (CWE-798): credentials loaded from environment variable, not hardcoded.
define('DB_HOST', 'db');
define('DB_USER', 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', 'myeduconnect');

// FIX: secure session cookie settings (HTTPS-only, HttpOnly, SameSite=Strict)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', 1800);

session_start();
