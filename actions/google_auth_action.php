<?php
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
