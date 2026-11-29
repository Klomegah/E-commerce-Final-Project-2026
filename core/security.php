<?php

/** Rate limiting + response security headers. */

function ask_security_headers()
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Returns true if the request is allowed; false if the bucket is over the limit.
 * $bucket e.g. "login", "register", "contact".
 */
function ask_rate_limit($bucket, $max = 10, $windowSeconds = 900)
{
    require_once __DIR__ . '/../classes/RateLimitClass.php';
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $key = preg_replace('/[^a-z0-9_|.:-]/i', '', $bucket . '|' . $ip);
    return (new RateLimitClass())->allow($key, (int) $max, (int) $windowSeconds);
}
