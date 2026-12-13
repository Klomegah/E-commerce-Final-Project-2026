<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Adapted the CrownCare register action: rate limit, country field, marketing opt-in, and the redirect that keeps the person signed out.
 *
 * Independent thought and direction:
 * - Register, then activate, then log in. I took that order from the lecturer's scanned brief and from the CrownCare register action.
 * - Country is collected here because I later required prices to follow the country chosen at sign-up.
 * - Terms must be accepted. I checked the terms against what the studio actually sells.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (!ask_rate_limit('register', 8, 3600)) {
    ask_form_error('Too many accounts created from this network. Please try again later.');
}

$controller = new CustomerController();
[$id, $errors] = $controller->register([
    'name' => trim($_POST['name'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'country' => trim($_POST['country'] ?? ''),
    'password' => (string) ($_POST['password'] ?? ''),
    'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
    'marketing_opt_in' => !empty($_POST['marketing_opt_in']),
    'agree_terms' => !empty($_POST['agree_terms']),
]);

if (!$id) {
    ask_form_error('', $errors);
}

/* Stay signed out until they open the activation email. */
$email = trim($_POST['email'] ?? '');
$redirectUrl = BASE_URL . 'views/resend_activation.php';
$message = 'Account created. Check your email for the activation link.';
$_SESSION['success'] = $message;
$_SESSION['old_input'] = ['email' => $email];
if (ask_is_ajax()) {
    ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => $message]);
}
redirect($redirectUrl);
