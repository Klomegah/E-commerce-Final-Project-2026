<?php

/* Copy to smtp_config.php and add the Gmail app password for Askphotoscompany@gmail.com.
 *
 * On the live host, set the same values as environment variables instead:
 * SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_FROM
 *
 * Gmail: Google Account → Security → 2-Step Verification → App passwords.
 */

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
    define('SMTP_PORT', 587);
    define('SMTP_USER', 'Askphotoscompany@gmail.com');
    define('SMTP_PASS', 'your_gmail_app_password');
    define('SMTP_FROM', 'Askphotoscompany@gmail.com');
}
