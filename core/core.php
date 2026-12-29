<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare bootstrap for this shop: base URL on XAMPP and on Railway, CSRF, sign-in, role checks, and form errors that return JSON.
 * - Added the admin remember-me cookie, the 30-minute customer idle timeout, and errors hidden on the live site.
 *
 * Independent thought and direction:
 * - Detect the folder, start the session, escape output, require admin or customer, and block an admin from buying. Those functions are CrownCare's core.php.
 * - I wanted the customer to be signed out after 30 idle minutes, and I kept sending this back because the admin was being signed out with them.
 * - Localhost shows errors. The live site only logs them. I set that once the site was on Railway.
 */

date_default_timezone_set('Africa/Accra');

/*
 * Bootstrap loaded by every page and action.
 * Works out BASE_URL from where the project folder is, so it is correct on
 * XAMPP and on the live host whatever folder the site is uploaded to.
 */
function ask_detect_base_url()
{
    $normalise = function ($path) {
        return rtrim(str_replace('\\', '/', (string) $path), '/');
    };

    $appRoot   = $normalise(realpath(dirname(__DIR__)));
    $script    = $normalise(realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptUrl = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($appRoot !== '' && $script !== '' && stripos($script, $appRoot . '/') === 0) {
        $inside = substr($script, strlen($appRoot));
        $tail   = substr($scriptUrl, -strlen($inside));

        if ($tail !== false && strcasecmp($tail, $inside) === 0) {
            return substr($scriptUrl, 0, strlen($scriptUrl) - strlen($inside)) . '/';
        }
    }

    /* Local XAMPP folder install vs hosted root (Railway/Render). */
    $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    return $local ? '/E-commerce-Final-Project-2026/' : '/';
}

define('BASE_URL', ask_detect_base_url());

define('ASK_IS_LOCAL', in_array(
    strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost')),
    ['localhost', '127.0.0.1', '::1'],
    true
));

$forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
define('ASK_IS_HTTPS', $forwardedProto === 'https'
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'));

const ASK_IDLE_TIMEOUT = 1800;
const ASK_ADMIN_SESSION_TTL = 31536000;

const ROLE_ADMIN = 1;
const ROLE_CUSTOMER = 2;

error_reporting(E_ALL);
ini_set('display_errors', ASK_IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function ask_render_error_page($code)
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $errorCode = $code;
    require __DIR__ . '/../views/error_page.php';
    exit;
}

set_exception_handler(function ($e) {
    error_log('AskPhotos error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (ASK_IS_LOCAL) {
        echo '<pre style="padding:16px;white-space:pre-wrap">'
            . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        exit;
    }

    ask_render_error_page(500);
});

if (session_status() === PHP_SESSION_NONE && !defined('ASK_NO_SESSION')) {
    /*
     * Sessions live in MySQL (askphotos_sessions). File sessions on Railway and
     * similar hosts disappear on restart / cold start, which was signing the
     * admin out even though admin is exempt from the idle timeout.
     */
    require_once __DIR__ . '/session_handler.php';
    AskSessionHandler::register();

    session_name('ASKPHOTOSSESSID');
    ini_set('session.gc_maxlifetime', (string) ASK_ADMIN_SESSION_TTL);
    ini_set('session.cookie_lifetime', (string) ASK_ADMIN_SESSION_TTL);
    /* Hosted apps sit at domain root; never pin the cookie to the XAMPP folder path. */
    $askCookiePath = ASK_IS_LOCAL ? BASE_URL : '/';
    session_set_cookie_params([
        'lifetime' => ASK_ADMIN_SESSION_TTL,
        'path' => $askCookiePath,
        'secure' => ASK_IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

require_once __DIR__ . '/security.php';
ask_security_headers();

/** Cookie path used for session + admin remember cookies. */
function ask_cookie_path()
{
    return ASK_IS_LOCAL ? BASE_URL : '/';
}

/**
 * Clear a signed-in session back to a guest, keeping cart/currency.
 * Admin auto-sign-out paths must not call this — only logout.php signs admin out.
 */
function ask_reset_to_guest_session($errorMessage = '')
{
    $guestCart = $_SESSION['guest_cart'] ?? null;
    $guestCurrency = $_SESSION['currency'] ?? null;
    $guestCountry = $_SESSION['display_country'] ?? null;
    $_SESSION = [];
    session_regenerate_id(true);
    if ($guestCart !== null) {
        $_SESSION['guest_cart'] = $guestCart;
    }
    if ($guestCurrency !== null) {
        $_SESSION['currency'] = $guestCurrency;
    }
    if ($guestCountry !== null) {
        $_SESSION['display_country'] = $guestCountry;
    }
    if ($errorMessage !== '') {
        $_SESSION['error'] = $errorMessage;
    }
}

function ask_admin_remember_cookie_name()
{
    return 'ASKPHOTOSADMIN';
}

/** Long-lived admin cookie so a wiped PHP session does not kick the studio out. */
function ask_issue_admin_remember($customerId)
{
    $customerId = (int) $customerId;
    if ($customerId < 1) {
        return;
    }
    try {
        require_once __DIR__ . '/db_class.php';
        $db = Database::connection();
        $db->query(
            "CREATE TABLE IF NOT EXISTS askphotos_admin_remember (
                selector CHAR(32) NOT NULL PRIMARY KEY,
                token_hash CHAR(64) NOT NULL,
                customer_id INT NOT NULL,
                expires_at INT UNSIGNED NOT NULL,
                KEY idx_admin_remember_customer (customer_id),
                KEY idx_admin_remember_expires (expires_at)
            ) ENGINE=InnoDB"
        );
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $hash = hash('sha256', $validator);
        $expires = time() + ASK_ADMIN_SESSION_TTL;
        $db->query('DELETE FROM askphotos_admin_remember WHERE customer_id = ' . $customerId);
        $stmt = $db->prepare(
            'INSERT INTO askphotos_admin_remember (selector, token_hash, customer_id, expires_at)
             VALUES (?, ?, ?, ?)'
        );
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('ssii', $selector, $hash, $customerId, $expires);
        $stmt->execute();
        $stmt->close();

        if (!headers_sent()) {
            setcookie(ask_admin_remember_cookie_name(), $selector . ':' . $validator, [
                'expires' => $expires,
                'path' => ask_cookie_path(),
                'secure' => ASK_IS_HTTPS,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    } catch (Throwable $e) {
        error_log('AskPhotos admin remember issue failed: ' . $e->getMessage());
    }
}

function ask_clear_admin_remember()
{
    $raw = (string) ($_COOKIE[ask_admin_remember_cookie_name()] ?? '');
    if ($raw !== '' && strpos($raw, ':') !== false) {
        [$selector] = explode(':', $raw, 2);
        $selector = preg_replace('/[^a-f0-9]/i', '', $selector);
        if ($selector !== '') {
            try {
                require_once __DIR__ . '/db_class.php';
                $db = Database::connection();
                $stmt = $db->prepare('DELETE FROM askphotos_admin_remember WHERE selector = ?');
                if ($stmt) {
                    $stmt->bind_param('s', $selector);
                    $stmt->execute();
                    $stmt->close();
                }
            } catch (Throwable $e) {
                error_log('AskPhotos admin remember clear failed: ' . $e->getMessage());
            }
        }
    }
    if (!headers_sent()) {
        setcookie(ask_admin_remember_cookie_name(), '', [
            'expires' => time() - 3600,
            'path' => ask_cookie_path(),
            'secure' => ASK_IS_HTTPS,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** If the PHP session was lost, rebuild admin login from the remember cookie. */
function ask_try_restore_admin_remember()
{
    if (isset($_SESSION['customer_id'])) {
        return;
    }
    $raw = (string) ($_COOKIE[ask_admin_remember_cookie_name()] ?? '');
    if ($raw === '' || strpos($raw, ':') === false) {
        return;
    }
    [$selector, $validator] = explode(':', $raw, 2);
    $selector = preg_replace('/[^a-f0-9]/i', '', $selector);
    $validator = preg_replace('/[^a-f0-9]/i', '', $validator);
    if ($selector === '' || $validator === '' || strlen($selector) !== 32 || strlen($validator) !== 64) {
        ask_clear_admin_remember();
        return;
    }

    try {
        require_once __DIR__ . '/db_class.php';
        require_once __DIR__ . '/../classes/CustomerClass.php';
        $db = Database::connection();
        $db->query(
            "CREATE TABLE IF NOT EXISTS askphotos_admin_remember (
                selector CHAR(32) NOT NULL PRIMARY KEY,
                token_hash CHAR(64) NOT NULL,
                customer_id INT NOT NULL,
                expires_at INT UNSIGNED NOT NULL,
                KEY idx_admin_remember_customer (customer_id),
                KEY idx_admin_remember_expires (expires_at)
            ) ENGINE=InnoDB"
        );
        $stmt = $db->prepare(
            'SELECT customer_id, token_hash, expires_at FROM askphotos_admin_remember WHERE selector = ? LIMIT 1'
        );
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('s', $selector);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$row || (int) $row['expires_at'] < time()) {
            ask_clear_admin_remember();
            return;
        }
        if (!hash_equals((string) $row['token_hash'], hash('sha256', $validator))) {
            ask_clear_admin_remember();
            return;
        }
        $customer = (new CustomerClass())->getById((int) $row['customer_id']);
        if (!$customer || (int) ($customer['user_role'] ?? 0) !== ROLE_ADMIN) {
            ask_clear_admin_remember();
            return;
        }

        $_SESSION['customer_id'] = (int) $customer['customer_id'];
        $_SESSION['customer_name'] = $customer['customer_name'];
        $_SESSION['customer_email'] = $customer['customer_email'];
        $_SESSION['user_role'] = ROLE_ADMIN;
        $_SESSION['last_active'] = time();
        /* Rotate the remember token so a stolen cookie is single-use after restore. */
        ask_issue_admin_remember((int) $customer['customer_id']);
    } catch (Throwable $e) {
        error_log('AskPhotos admin remember restore failed: ' . $e->getMessage());
    }
}

/* Rebuild admin session before idle/CSRF checks if the DB session row was lost. */
ask_try_restore_admin_remember();

/* Customers are signed out after 30 minutes without a request. Admin is never auto-signed-out. */
if (isset($_SESSION['customer_id'])) {
    $isAdminSession = isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === ROLE_ADMIN;
    $lastActive = (int) ($_SESSION['last_active'] ?? time());

    if (!$isAdminSession && (time() - $lastActive) > ASK_IDLE_TIMEOUT) {
        ask_reset_to_guest_session('You were signed out after 30 minutes without activity. Please sign in again.');
    } else {
        $_SESSION['last_active'] = time();
    }
}

/* ---------------------------------------------------------------------------
   Form tokens (CSRF). Every POST must send the session's token as a hidden
   "csrf_token" field or an "X-CSRF-Token" header. The Paystack webhook
   defines ASK_SKIP_CSRF because it is verified by its HMAC signature instead.
   ------------------------------------------------------------------------ */
function ask_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function ask_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(ask_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function ask_is_ajax()
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function ask_json($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function ask_back_url($fallback = null)
{
    $fallback = $fallback ?: BASE_URL . 'index.php';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $path = parse_url($referer, PHP_URL_PATH) ?: '';
    $host = parse_url($referer, PHP_URL_HOST) ?: '';
    $ownHost = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');

    if ($referer !== '' && strcasecmp($host, $ownHost) === 0 && stripos($path, BASE_URL) === 0) {
        $query = parse_url($referer, PHP_URL_QUERY);
        return $path . ($query ? '?' . $query : '');
    }

    return $fallback;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('ASK_SKIP_CSRF')) {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $message = 'The file you chose is too large to upload. Please choose a smaller image.';
        if (ask_is_ajax()) {
            ask_json(['ok' => false, 'message' => $message], 413);
        }
        $_SESSION['error'] = $message;
        header('Location: ' . ask_back_url());
        exit;
    }

    $sentToken = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');

    if ($sessionToken === '' || $sentToken === '' || !hash_equals($sessionToken, $sentToken)) {
        $stillSignedIn = isset($_SESSION['customer_id']);
        $isAdminSession = isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === ROLE_ADMIN;
        /* Admin stays signed in; stale forms just need a fresh page/token. */
        if ($stillSignedIn) {
            unset($_SESSION['csrf_token']);
            ask_csrf_token();
            $message = $isAdminSession
                ? 'Please try saving again.'
                : 'Please try that again.';
        } else {
            $message = 'Please sign in again.';
        }
        if (ask_is_ajax()) {
            ask_json(['ok' => false, 'message' => $message], 419);
        }
        $_SESSION['error'] = $message;
        header('Location: ' . ask_back_url());
        exit;
    }
}

require_once __DIR__ . '/site_config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db_class.php';

/* Railway variables override the local config files. Empty values are ignored. */
$askEnv = function ($name) {
    $value = getenv($name);
    return is_string($value) ? trim($value) : '';
};

if (!defined('PAYSTACK_SECRET_KEY') && $askEnv('PAYSTACK_SECRET_KEY') !== '') {
    define('PAYSTACK_MODE', $askEnv('PAYSTACK_MODE') !== '' ? $askEnv('PAYSTACK_MODE') : 'test');
    define('PAYSTACK_PUBLIC_KEY', $askEnv('PAYSTACK_PUBLIC_KEY'));
    define('PAYSTACK_SECRET_KEY', $askEnv('PAYSTACK_SECRET_KEY'));
    define('PAYSTACK_CURRENCY', $askEnv('PAYSTACK_CURRENCY') !== '' ? $askEnv('PAYSTACK_CURRENCY') : 'GHS');
}

if (!defined('GOOGLE_CLIENT_ID') && $askEnv('GOOGLE_CLIENT_ID') !== '') {
    define('GOOGLE_CLIENT_ID', $askEnv('GOOGLE_CLIENT_ID'));
    define('GOOGLE_CLIENT_SECRET', $askEnv('GOOGLE_CLIENT_SECRET'));
}

if (!defined('BREVO_API_KEY') && $askEnv('BREVO_API_KEY') !== '') {
    define('BREVO_API_KEY', $askEnv('BREVO_API_KEY'));
}
if (!defined('BREVO_FROM') && $askEnv('BREVO_FROM') !== '') {
    define('BREVO_FROM', $askEnv('BREVO_FROM'));
}

if (!defined('RESEND_API_KEY') && $askEnv('RESEND_API_KEY') !== '') {
    define('RESEND_API_KEY', $askEnv('RESEND_API_KEY'));
}
if (!defined('RESEND_FROM') && $askEnv('RESEND_FROM') !== '') {
    define('RESEND_FROM', $askEnv('RESEND_FROM'));
}

if (!defined('SMTP_HOST') && $askEnv('SMTP_HOST') !== '') {
    define('SMTP_HOST', $askEnv('SMTP_HOST'));
    define('SMTP_PORT', (int) ($askEnv('SMTP_PORT') !== '' ? $askEnv('SMTP_PORT') : 587));
    define('SMTP_USER', $askEnv('SMTP_USER') !== '' ? $askEnv('SMTP_USER') : ASK_CONTACT_EMAIL);
    define('SMTP_PASS', $askEnv('SMTP_PASS'));
    define('SMTP_FROM', $askEnv('SMTP_FROM') !== '' ? $askEnv('SMTP_FROM') : ASK_CONTACT_EMAIL);
}

$paystackConfig = __DIR__ . '/paystack_config.php';
if (!is_file($paystackConfig)) {
    $paystackConfig = __DIR__ . '/paystack_config_example.php';
}
require_once $paystackConfig;
require_once __DIR__ . '/paystack.php';

$googleConfig = __DIR__ . '/google_config.php';
if (!is_file($googleConfig)) {
    $googleConfig = __DIR__ . '/google_config_example.php';
}
require_once $googleConfig;
require_once __DIR__ . '/google_oauth.php';

$smtpConfig = __DIR__ . '/smtp_config.php';
if (!is_file($smtpConfig)) {
    $smtpConfig = __DIR__ . '/smtp_config_example.php';
}
require_once $smtpConfig;
require_once __DIR__ . '/mailer.php';

/* A signed-in customer that no longer exists is signed out. Admin is kept signed in. */
if (isset($_SESSION['customer_id'])) {
    require_once __DIR__ . '/../classes/CustomerClass.php';
    $isAdminSession = isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === ROLE_ADMIN;
    $sessionCustomer = (new CustomerClass())->getById((int) $_SESSION['customer_id']);
    if (!$sessionCustomer) {
        if (!$isAdminSession) {
            ask_reset_to_guest_session('Please sign in again.');
        }
    } elseif ((int) $sessionCustomer['user_role'] !== (int) ($_SESSION['user_role'] ?? 0)) {
        /* Role mismatch is a real security issue — clear everyone, including admin. */
        ask_reset_to_guest_session('Please sign in again.');
    } elseif (!empty($sessionCustomer['customer_country'])
        && (int) ($sessionCustomer['user_role'] ?? 0) === ROLE_CUSTOMER) {
        /* Keep shop currency aligned with the account country. */
        ask_set_currency_from_country($sessionCustomer['customer_country']);
    }
    unset($sessionCustomer);
}


function get_customer_id()
{
    return isset($_SESSION['customer_id']) ? (int) $_SESSION['customer_id'] : 0;
}

function redirect($url)
{
    header("Location: $url");
    exit;
}

function ask_not_found()
{
    ask_render_error_page(404);
}

/** Hostname from the current request, without a port. */
function ask_request_hostname()
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    return is_string($host) ? $host : '';
}

/**
 * Hosts this shop is allowed to put in absolute links.
 * Custom domain, Railway fallback, and local XAMPP all stay valid.
 */
function ask_allowed_hosts()
{
    static $hosts = null;
    if ($hosts !== null) {
        return $hosts;
    }

    $hosts = [
        'localhost',
        '127.0.0.1',
        '::1',
        'www.askphotoss.com',
        'askphotoss.com',
        'askphotos.up.railway.app',
    ];

    $candidates = [
        defined('ASK_SITE_URL') ? ASK_SITE_URL : '',
        getenv('RAILWAY_PUBLIC_DOMAIN') ?: '',
        getenv('RAILWAY_STATIC_URL') ?: '',
        getenv('RAILWAY_SERVICE_WEB_URL') ?: '',
        getenv('RENDER_EXTERNAL_URL') ?: '',
        getenv('RENDER_EXTERNAL_HOSTNAME') ?: '',
    ];

    foreach ($candidates as $value) {
        $value = trim((string) $value);
        if ($value === '') {
            continue;
        }
        if (!preg_match('#^https?://#i', $value)) {
            $value = 'https://' . $value;
        }
        $parsed = parse_url($value, PHP_URL_HOST);
        if (is_string($parsed) && $parsed !== '') {
            $hosts[] = strtolower($parsed);
        }
    }

    $hosts = array_values(array_unique($hosts));
    return $hosts;
}

/**
 * Public origin for the current visit. Uses the request host when it is one
 * of ours, otherwise ASK_SITE_URL (the Railway fallback on the live app).
 */
function ask_public_site_url()
{
    $hostname = ask_request_hostname();
    if ($hostname !== '' && in_array($hostname, ask_allowed_hosts(), true)) {
        $local = in_array($hostname, ['localhost', '127.0.0.1', '::1'], true);
        $scheme = ($local && !ASK_IS_HTTPS) ? 'http' : 'https';
        $hostHeader = $hostname;
        if ($local) {
            $rawHost = (string) ($_SERVER['HTTP_HOST'] ?? $hostname);
            if (preg_match('/:\d+$/', $rawHost)) {
                $hostHeader = $rawHost;
            }
            return $scheme . '://' . $hostHeader . rtrim(BASE_URL, '/');
        }
        return $scheme . '://' . $hostname;
    }

    return rtrim(ASK_SITE_URL, '/');
}

/**
 * Absolute URL for emails, Google, and Paystack callbacks.
 * Follows the current allowed host so the custom domain and the Railway
 * fallback both return to the same place the visitor started. Unknown hosts
 * fall back to ASK_SITE_URL.
 */
function absolute_url($path)
{
    $path = (string) $path;
    if (strpos($path, BASE_URL) === 0) {
        $path = substr($path, strlen(BASE_URL));
    }
    return rtrim(ask_public_site_url(), '/') . '/' . ltrim($path, '/');
}

function ask_sign_in(array $customer)
{
    session_regenerate_id(true);

    $_SESSION['customer_id'] = (int) $customer['customer_id'];
    $_SESSION['customer_name'] = $customer['customer_name'];
    $_SESSION['customer_email'] = $customer['customer_email'];
    $_SESSION['user_role'] = (int) $customer['user_role'];
    $_SESSION['last_active'] = time();
    unset($_SESSION['csrf_token']);
    if (!empty($customer['customer_country'])) {
        ask_set_currency_from_country($customer['customer_country']);
    }
    if ((int) $customer['user_role'] === ROLE_ADMIN) {
        ask_issue_admin_remember((int) $customer['customer_id']);
    }
    /* Flush now so a redirect cannot race a failed shutdown write. */
    session_write_close();
    session_start();
}

function ask_home_for_role()
{
    return is_admin() ? BASE_URL . 'views/admin/index.php' : BASE_URL . 'index.php';
}

function is_logged_in()
{
    return isset($_SESSION['customer_id']);
}

function is_admin()
{
    return isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === ROLE_ADMIN;
}

function is_customer()
{
    return is_logged_in() && !is_admin();
}

function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please sign in to continue.';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        redirect(BASE_URL . 'views/login.php');
    }
}

function require_customer()
{
    require_login();
    if (!is_customer()) {
        redirect(ask_home_for_role());
    }
}

function require_admin()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please sign in to continue.';
        redirect(BASE_URL . 'views/login.php');
    }
    if (!is_admin()) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        redirect(ask_home_for_role());
    }
}

/** Admins can't buy. Used on the cart, checkout and payment. */
function block_admin_purchase()
{
    if (is_admin()) {
        if (ask_is_ajax()) {
            ask_json(['ok' => false, 'message' => 'Admin accounts cannot place orders.'], 403);
        }
        redirect(ask_home_for_role());
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Server-side checks for posted fields. HTML required is not enough.
 * Each rule may set: required, label, max, minlen, type (text|email|url|number|int|enum),
 * min, maxnum, options.
 * Returns [clean values, field => message].
 */
function ask_validate(array $rules, array $source = null)
{
    $source = $source ?? $_POST;
    $values = [];
    $errors = [];
    foreach ($rules as $name => $rule) {
        $raw = $source[$name] ?? '';
        $value = is_string($raw) ? trim($raw) : (is_numeric($raw) ? trim((string) $raw) : '');
        $label = $rule['label'] ?? 'This field';
        $type = $rule['type'] ?? 'text';
        $max = (int) ($rule['max'] ?? 0);
        $minLen = (int) ($rule['minlen'] ?? 0);

        if (!empty($rule['required']) && $value === '') {
            $errors[$name] = $label . ' is required.';
            $values[$name] = $type === 'int' || $type === 'number' ? 0 : '';
            continue;
        }
        if ($value === '') {
            $values[$name] = $type === 'int' || $type === 'number' ? 0 : '';
            continue;
        }
        if ($max > 0 && mb_strlen($value) > $max) {
            $errors[$name] = $label . ' must be ' . $max . ' characters or fewer.';
        } elseif ($minLen > 0 && mb_strlen($value) < $minLen) {
            $errors[$name] = $label . ' must be at least ' . $minLen . ' characters.';
        } elseif ($type === 'url') {
            $url = ask_http_url($value);
            if ($url === '') {
                $errors[$name] = $label . ' must be a valid web address.';
            } else {
                $value = $url;
            }
        } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$name] = $label . ' must be a valid email address.';
        } elseif ($type === 'number' || $type === 'int') {
            if (!is_numeric($value)) {
                $errors[$name] = $label . ' must be a number.';
            } else {
                $num = $type === 'int' ? (int) $value : round((float) $value, 2);
                if (isset($rule['min']) && $num < $rule['min']) {
                    $errors[$name] = $label . ' must be at least ' . $rule['min'] . '.';
                } elseif (isset($rule['maxnum']) && $num > $rule['maxnum']) {
                    $errors[$name] = $label . ' must be ' . $rule['maxnum'] . ' or less.';
                } else {
                    $value = $num;
                }
            }
        } elseif ($type === 'enum') {
            $options = $rule['options'] ?? [];
            if (!in_array($value, $options, true)) {
                $errors[$name] = 'Choose a valid ' . strtolower($label) . '.';
            }
        }
        $values[$name] = $value;
    }
    return [$values, $errors];
}

/** Stops the request when server-side checks failed. */
function ask_reject(array $errors, $backUrl = null)
{
    if (!$errors) {
        return;
    }
    ask_form_error((string) reset($errors), $errors, $backUrl);
}

/** Courier line emailed to the buyer: a name and a callable number. */
function ask_courier_note_issue($note)
{
    $note = trim((string) $note);
    if ($note === '') {
        return 'Add the courier’s name and phone number. It is emailed to the buyer.';
    }
    if (mb_strlen($note) > 500) {
        return 'Keep the courier note under 500 characters.';
    }
    if (!preg_match('/\p{L}/u', $note)) {
        return 'Include the courier’s name as well as their phone number.';
    }
    $digits = preg_replace('/\D+/', '', $note);
    if (strlen($digits) < 9 || strlen($digits) > 15) {
        return 'Include a phone number the buyer can call, for example 024 000 0000.';
    }
    return '';
}

function ask_form_error($message, array $fieldErrors = [], $backUrl = null)
{
    if ($message === '' && $fieldErrors) {
        $message = (string) reset($fieldErrors);
    }
    if (ask_is_ajax()) {
        ask_json(['ok' => false, 'message' => $message, 'errors' => $fieldErrors], 422);
    }

    $_SESSION['field_errors'] = $fieldErrors;
    $old = $_POST;
    foreach (array_keys($old) as $key) {
        if (stripos($key, 'pass') !== false || $key === 'csrf_token') {
            unset($old[$key]);
        }
    }
    $_SESSION['old_input'] = $old;
    $_SESSION['error'] = $message !== '' ? $message : (reset($fieldErrors) ?: 'Please check the form.');

    redirect($backUrl ?: ask_back_url());
}

/** Records an admin action in the activity log. Never breaks the request if logging fails. */
function ask_log_activity($action, $area = null, $subject = null)
{
    try {
        require_once __DIR__ . '/../classes/ActivityClass.php';
        if ($area === null) {
            $areas = [
                'admin_order_action' => 'Orders', 'admin_save_print_action' => 'Prints', 'admin_size_action' => 'Print sizes',
                'admin_preset_action' => 'Presets', 'admin_booking_action' => 'Bookings', 'admin_save_service_action' => 'Services',
                'admin_site_action' => 'Website',
                'admin_exhibition_action' => 'Exhibitions', 'admin_behind_action' => 'Behind The Image',
                'admin_award_action' => 'Awards',
            ];
            $area = $areas[basename($_SERVER['SCRIPT_NAME'] ?? '', '.php')] ?? 'Admin';
        }
        if ($subject === null) {
            foreach (['title', 'name'] as $key) {
                if (!empty($_POST[$key]) && is_string($_POST[$key])) {
                    $subject = trim($_POST[$key]);
                    break;
                }
            }
        }
        (new ActivityClass())->add(
            get_customer_id(), $_SESSION['customer_name'] ?? null, $area, $action, $subject, $_SERVER['REMOTE_ADDR'] ?? null
        );
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

/**
 * Pull one flash notice for an on-page banner (e.g. login after register).
 * Prefer this on auth pages so the text stays until the person moves on.
 */
function ask_take_notice()
{
    foreach (['error', 'success'] as $type) {
        if (empty($_SESSION[$type])) {
            continue;
        }
        $message = (string) $_SESSION[$type];
        unset($_SESSION[$type]);
        return ['type' => $type, 'message' => $message];
    }
    return null;
}

/** One-time notices for the next page. Rendered as data, never as a banner. */
function ask_notice_script()
{
    $notices = [];
    foreach (['error', 'success'] as $type) {
        if (empty($_SESSION[$type])) {
            continue;
        }
        $notices[] = ['type' => $type, 'message' => (string) $_SESSION[$type]];
        unset($_SESSION[$type]);
    }
    if (!$notices) {
        return '';
    }
    return '<script type="application/json" data-page-notices>'
        . json_encode($notices, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . '</script>';
}

function ask_form_success($redirectUrl, $message = '')
{
    if (is_admin() && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && strpos($_SERVER['SCRIPT_NAME'] ?? '', '/actions/admin_') !== false) {
        ask_log_activity($message !== '' ? $message : 'Saved changes');
    }
    if ($message !== '') {
        $_SESSION['success'] = $message;
    }
    unset($_SESSION['old_input'], $_SESSION['field_errors']);

    if (ask_is_ajax()) {
        ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => $message]);
    }
    redirect($redirectUrl);
}

function ask_old($key, $default = '')
{
    return $_SESSION['old_input'][$key] ?? $default;
}

function ask_take_field_errors()
{
    $errors = $_SESSION['field_errors'] ?? [];
    unset($_SESSION['field_errors']);
    return is_array($errors) ? $errors : [];
}

function ask_forget_old()
{
    unset($_SESSION['old_input']);
}
