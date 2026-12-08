<?php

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

    return '/E-commerce-Final-Project-2026/';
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
     * Keep these session files out of the shared PHP temp folder. Other local
     * apps garbage-collect that folder after 24 minutes, which was signing
     * the admin out. The web user cannot always write to sys_get_temp_dir(),
     * so fall back to a subfolder of the configured session path.
     */
    $askSessionParents = [rtrim((string) sys_get_temp_dir(), '/\\')];
    $askConfiguredSessions = (string) ini_get('session.save_path');
    if (strpos($askConfiguredSessions, ';') !== false) {
        $askConfiguredSessions = substr($askConfiguredSessions, (int) strrpos($askConfiguredSessions, ';') + 1);
    }
    $askSessionParents[] = rtrim($askConfiguredSessions, '/\\');
    foreach (array_unique($askSessionParents) as $askSessionParent) {
        if ($askSessionParent === '' || !is_dir($askSessionParent) || !is_writable($askSessionParent)) {
            continue;
        }
        $askSessionDir = $askSessionParent . DIRECTORY_SEPARATOR . 'askphotos-sessions';
        if (!is_dir($askSessionDir)) {
            @mkdir($askSessionDir, 0700, true);
        }
        if (is_dir($askSessionDir) && is_writable($askSessionDir)) {
            ini_set('session.save_path', $askSessionDir);
            break;
        }
    }
    session_name('ASKPHOTOSSESSID');
    ini_set('session.gc_maxlifetime', (string) ASK_ADMIN_SESSION_TTL);
    ini_set('session.cookie_lifetime', (string) ASK_ADMIN_SESSION_TTL);
    session_set_cookie_params([
        'lifetime' => ASK_ADMIN_SESSION_TTL,
        'path' => BASE_URL,
        'secure' => ASK_IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

require_once __DIR__ . '/security.php';
ask_security_headers();

/* Customers are signed out after 30 minutes without a request. Admin is not. */
if (isset($_SESSION['customer_id'])) {
    $isAdminSession = isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === ROLE_ADMIN;
    $lastActive = (int) ($_SESSION['last_active'] ?? time());

    if (!$isAdminSession && (time() - $lastActive) > ASK_IDLE_TIMEOUT) {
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
        $_SESSION['error'] = 'You were signed out after 30 minutes without activity. Please sign in again.';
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

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sentToken)) {
        $message = 'Your session expired. Please try again.';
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

/* A signed-in account that no longer exists (deleted, or the database was reinstalled) is signed out. */
if (isset($_SESSION['customer_id'])) {
    require_once __DIR__ . '/../classes/CustomerClass.php';
    $sessionCustomer = (new CustomerClass())->getById((int) $_SESSION['customer_id']);
    if (!$sessionCustomer || (int) $sessionCustomer['user_role'] !== (int) ($_SESSION['user_role'] ?? 0)) {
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
        $_SESSION['error'] = 'Please sign in again.';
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

/**
 * Absolute URL for emails and Paystack callbacks. Built from ASK_SITE_URL,
 * never from the Host header, so links can't be pointed at another site.
 */
function absolute_url($path)
{
    $path = (string) $path;
    if (strpos($path, BASE_URL) === 0) {
        $path = substr($path, strlen(BASE_URL));
    }
    return rtrim(ASK_SITE_URL, '/') . '/' . ltrim($path, '/');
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

function ask_form_error($message, array $fieldErrors = [], $backUrl = null)
{
    if (ask_is_ajax()) {
        ask_json(['ok' => false, 'message' => $message, 'errors' => $fieldErrors], 422);
    }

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
    unset($_SESSION['old_input']);

    if (ask_is_ajax()) {
        ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => $message]);
    }
    redirect($redirectUrl);
}

function ask_old($key, $default = '')
{
    return $_SESSION['old_input'][$key] ?? $default;
}

function ask_forget_old()
{
    unset($_SESSION['old_input']);
}
