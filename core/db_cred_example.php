<?php

/* Copy to db_cred.php. Homebrew MariaDB uses 127.0.0.1 (TCP), not the XAMPP socket. */

if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', 3306);
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'askphotos_db');
}
