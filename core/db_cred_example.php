<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Public example with empty placeholders, matching the CrownCare db_cred example.
 *
 * Independent thought and direction:
 * - The real credentials stay in db_cred.php, which I fill. The example is what someone clones.
 * - On Railway the same values are environment variables, not this file. I set those on the host.
 */

/* Copy to db_cred.php. XAMPP MySQL on localhost (the server MariaDB speaks the MySQL protocol). */

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_PORT', 3306);
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'askphotos_db');
}
