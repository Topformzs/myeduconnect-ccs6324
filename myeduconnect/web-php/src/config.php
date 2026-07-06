<?php
// Intentional misconfiguration: hardcoded weak DB credentials checked into source (CWE-798)
define('DB_HOST', 'db');
define('DB_USER', 'root');
define('DB_PASS', 'root123');
define('DB_NAME', 'myeduconnect');

session_start();
