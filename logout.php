<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Signs the person out, clears the admin remember-me cookie, and goes back to the homepage without a popup.
 *
 * Independent thought and direction:
 * - The CrownCare logout was repurposed and kept the same.
 * - The admin stays signed in through the idle time. Signing out on this page has to actually end it, including the remember-me cookie. I kept hitting the opposite: the admin was getting signed out when they were just sitting there, and then not staying signed out when they meant to leave.
 * - I didn't want a "you are signed out" message. The header already shows it. I asked for the same thing on sign-in.
 */
require_once __DIR__ . '/core/core.php';

if (is_admin()) {
    ask_log_activity('Signed out', 'Account', '');
}
ask_clear_admin_remember();
$_SESSION = [];
session_regenerate_id(true);
/* No toast — header state is enough. */
redirect(BASE_URL . 'index.php');
