<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Builds the Google redirect, exchanges the code, and reads the profile.
 *
 * Independent thought and direction:
 * - CrownCare had no Google sign-in. I created the OAuth client and chose the studio Google account.
 * - I fixed the live error "Access blocked: This app's request is invalid" by matching the redirect URI to google_callback_action.php on localhost, on the custom domain, and on Railway.
 * - The client id and secret are in google_config.php, which I filled and which is not committed.
 */

/**
 * Google OAuth 2.0 helpers (authorization code flow). No Composer dependency.
 */

define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GOOGLE_USERINFO_URL', 'https://openidconnect.googleapis.com/v1/userinfo');

function google_oauth_is_configured()
{
    if (!defined('GOOGLE_CLIENT_ID') || !defined('GOOGLE_CLIENT_SECRET')) {
        return false;
    }
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
        return false;
    }
    if (strpos(GOOGLE_CLIENT_ID, 'your_google_client_id') !== false) {
        return false;
    }
    if (strpos(GOOGLE_CLIENT_SECRET, 'your_google_client_secret') !== false) {
        return false;
    }
    return true;
}

function google_oauth_redirect_uri()
{
    return absolute_url('actions/google_callback_action.php');
}

/** Starts OAuth: stores CSRF state and returns the Google consent URL. */
function google_oauth_start_url()
{
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => google_oauth_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'access_type' => 'online',
        'prompt' => 'select_account',
    ];
    return GOOGLE_AUTH_URL . '?' . http_build_query($params);
}

/**
 * Exchanges the authorization code for tokens and returns Google profile data.
 * Returns [profile|false, errorMessage].
 */
function google_oauth_exchange($code, $state)
{
    if (!google_oauth_is_configured()) {
        return [false, 'Google sign-in is not configured yet.'];
    }

    $expected = (string) ($_SESSION['google_oauth_state'] ?? '');
    unset($_SESSION['google_oauth_state']);
    if ($expected === '' || !hash_equals($expected, (string) $state)) {
        return [false, 'Google sign-in could not be verified. Please try again.'];
    }

    $code = trim((string) $code);
    if ($code === '') {
        return [false, 'Google did not return an authorization code.'];
    }

    $token = google_oauth_http_post(GOOGLE_TOKEN_URL, [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => google_oauth_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);
    if (!$token || empty($token['access_token'])) {
        $hint = is_array($token) ? (string) ($token['error_description'] ?? $token['error'] ?? '') : '';
        error_log('Google token exchange failed: ' . ($hint !== '' ? $hint : 'unknown'));
        return [false, 'Could not complete Google sign-in. Please try again.'];
    }

    $profile = google_oauth_http_get(GOOGLE_USERINFO_URL, (string) $token['access_token']);
    if (!$profile || empty($profile['sub']) || empty($profile['email'])) {
        return [false, 'Google did not return a usable account profile.'];
    }
    if (empty($profile['email_verified']) && empty($profile['verified_email'])) {
        return [false, 'Please verify your Google email address, then try again.'];
    }

    return [[
        'google_id' => (string) $profile['sub'],
        'email' => strtolower(trim((string) $profile['email'])),
        'name' => trim((string) ($profile['name'] ?? $profile['given_name'] ?? 'Guest')),
        'picture' => (string) ($profile['picture'] ?? ''),
    ], ''];
}

function google_oauth_http_post($url, array $fields)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('Google OAuth cURL error: ' . $curlError);
        return false;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : false;
}

function google_oauth_http_get($url, $accessToken)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('Google userinfo cURL error: ' . $curlError);
        return false;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : false;
}
