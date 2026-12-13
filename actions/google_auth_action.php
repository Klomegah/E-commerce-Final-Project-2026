<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Starts the Google redirect when the keys exist, and rate-limits repeats.
 *
 * Independent thought and direction:
 * - I created the OAuth client. I decided it should be the studio's Google account, and I wrote her the steps.
 * - The keys live in core/google_config.php, which I filled and which is not committed.
 */
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(ask_home_for_role());
}

if (!google_oauth_is_configured()) {
    $_SESSION['error'] = 'Google sign-in is not set up yet. Add your keys in core/google_config.php.';
    redirect(BASE_URL . 'views/login.php');
}

if (!ask_rate_limit('google_auth', 20, 900)) {
    $_SESSION['error'] = 'Too many Google sign-in attempts. Please wait a few minutes.';
    redirect(BASE_URL . 'views/login.php');
}

redirect(google_oauth_start_url());
