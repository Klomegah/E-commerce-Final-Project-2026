<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Sends the response headers and checks the rate-limit table before login, register, and reset.
 *
 * Independent thought and direction:
 * - I added the headers and the attempt limits from Information Security: nosniff, frame options, referrer policy, and a cap on repeated posts.
 * - CrownCare already counted failed sign-ins on the customer. I kept that and put this limit in front of the forms that send mail.
 */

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

/**
 * Problem with a newly chosen password, or '' when it is acceptable.
 * same checks in js/app.js (passwordIssue).
 */
function ask_password_issue(string $password, string $email = '', string $name = ''): string
{
    $length = strlen($password);
    if ($length < 10) {
        return 'Use at least 10 characters, with an uppercase letter, a lowercase letter, and a number.';
    }
    if ($length > 72) {
        return 'Please keep your password under 72 characters.';
    }
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Use an uppercase letter, a lowercase letter, and a number.';
    }
    if (preg_match_all('/\p{L}/u', $password) < 4) {
        return 'Use at least four letters. A string of numbers is too easy to guess.';
    }

    $folded = mb_strtolower($password, 'UTF-8');
    $compact = preg_replace('/\s+/u', '', $folded);
    $passLetters = preg_replace('/[^\p{L}]/u', '', $folded);
    $emailFold = mb_strtolower(trim($email), 'UTF-8');
    $local = strstr($emailFold, '@', true);
    $localLetters = preg_replace('/[^\p{L}]/u', '', $local === false ? '' : $local);
    $nameLetters = preg_replace('/[^\p{L}]/u', '', mb_strtolower(trim($name), 'UTF-8'));
    if ($emailFold !== '' && ($folded === $emailFold || ($local !== false && $local !== '' && $compact === $local))) {
        return 'Don\'t use your email address as the password.';
    }
    if ($localLetters !== '' && mb_strlen($localLetters) >= 4 && $passLetters === $localLetters) {
        return 'Don\'t use your email address as the password.';
    }
    if ($nameLetters !== '' && mb_strlen($nameLetters) >= 3 && $passLetters === $nameLetters) {
        return 'Don\'t use your name as the password.';
    }

    $common = [
        'password', 'password1', 'password12', 'password123', 'password1234',
        'qwerty', 'qwerty1', 'qwerty12', 'qwerty123', 'qwerty1234', 'qwertyuiop',
        'letmein', 'letmein1', 'letmein12', 'welcome', 'welcome1', 'welcome12', 'welcome123',
        'iloveyou', 'iloveyou1', 'iloveyou12', 'admin123', 'admin1234', 'admin12345',
        'abc123', 'abc12345', 'changeme', 'changeme1', 'changeme12',
        'football', 'football1', 'baseball', 'baseball1', 'monkey123', 'dragon123',
        'master123', 'login123', 'princess1', 'starwars1', 'trustno1', 'sunshine1', 'sunshine12',
        'askphotos', 'askphotos1', 'passw0rd', 'p@ssw0rd',
    ];
    if (in_array($folded, $common, true) || in_array($compact, $common, true)) {
        return 'That password is too common. Choose something less obvious.';
    }
    if (ask_password_is_repetitive($folded)) {
        return 'Avoid a repeated or sequential password, such as 1111111111 or abcdefghij.';
    }
    return '';
}

/** True when the password is one repeated character, a straight run, or a keyboard walk. */
function ask_password_is_repetitive(string $lower): bool
{
    $alnum = preg_replace('/[^a-z0-9]/', '', $lower);
    $len = strlen($alnum);
    if ($alnum === '' || $len < 4) {
        return false;
    }
    $counts = count_chars($alnum, 1);
    if (max($counts) / $len >= 0.7) {
        return true;
    }
    if (ask_password_is_straight($alnum)) {
        return true;
    }
    $letters = preg_replace('/[^a-z]/', '', $alnum);
    $digits = preg_replace('/[^0-9]/', '', $alnum);
    $lettersStraight = strlen($letters) >= 6 && (ask_password_is_straight($letters) || ask_password_is_keyboard($letters));
    $digitsStraight = strlen($digits) >= 6 && ask_password_is_straight($digits);
    if ($lettersStraight && strlen($digits) <= 2) {
        return true;
    }
    if ($digitsStraight && strlen($letters) <= 2) {
        return true;
    }
    return false;
}

function ask_password_is_straight(string $value): bool
{
    $len = strlen($value);
    if ($len < 2) {
        return false;
    }
    $up = true;
    $down = true;
    for ($i = 1; $i < $len; $i++) {
        $diff = ord($value[$i]) - ord($value[$i - 1]);
        if ($diff !== 1) {
            $up = false;
        }
        if ($diff !== -1) {
            $down = false;
        }
    }
    return $up || $down;
}

function ask_password_is_keyboard(string $letters): bool
{
    $rows = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'poiuytrewq', 'lkjhgfdsa', 'mnbvcxz'];
    foreach ($rows as $row) {
        if (strlen($letters) >= 6 && str_contains($row, $letters)) {
            return true;
        }
    }
    return false;
}
