<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Reads Google's return, finds or creates the customer, then merges the guest cart and wishlist the same way as the password login.
 *
 * Independent thought and direction:
 * - I debugged the live error "Access blocked: This app's request is invalid" by matching the redirect URI to this action on localhost and on Railway.
 * - A Google account still cannot skip activation rules I set for password accounts, and an admin still lands in the admin home.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../classes/WishlistClass.php';

if (is_logged_in()) {
    redirect(ask_home_for_role());
}

if (!empty($_GET['error'])) {
    $_SESSION['error'] = 'Google sign-in was cancelled.';
    redirect(BASE_URL . 'views/login.php');
}

[$profile, $err] = google_oauth_exchange($_GET['code'] ?? '', $_GET['state'] ?? '');
if (!$profile) {
    $_SESSION['error'] = $err !== '' ? $err : 'Google sign-in failed.';
    redirect(BASE_URL . 'views/login.php');
}

[$customer, $loginErr] = (new CustomerController())->loginOrRegisterWithGoogle($profile);
if (!$customer) {
    $_SESSION['error'] = $loginErr !== '' ? $loginErr : 'Could not sign you in with Google.';
    redirect(BASE_URL . 'views/login.php');
}

ask_sign_in($customer);
if (is_admin()) {
    ask_log_activity('Signed in with Google', 'Account', '');
}
if (is_customer()) {
    (new CartController())->mergeGuestCart(get_customer_id());
    (new WishlistClass())->mergeGuestIntoCustomer(get_customer_id());
}

$next = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
if ($next === '' || strpos($next, BASE_URL) !== 0 || is_admin()) {
    $next = ask_home_for_role();
}
redirect($next);
