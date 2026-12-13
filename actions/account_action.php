<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Profile, password, marketing, and delete handlers, refactored from the CrownCare account actions (edit account, change password, delete account).
 * - Changing country on the profile also switches the currency for the session.
 *
 * Independent thought and direction:
 * - The CrownCare account actions were repurposed and kept: edit your details, change your password, and delete the account with your current password.
 * - I added marketing emails as an on/off choice after I decided the studio should not email people who did not ask.
 * - Delete asks for the password again. That check is from Information Security, and I confirmed a deleted customer is signed out.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_customer();

$op = $_POST['op'] ?? '';
$controller = new CustomerController();
$cid = get_customer_id();
$back = BASE_URL . 'views/account_settings.php';

if ($op === 'profile') {
    [$ok, $errors] = $controller->updateProfile($cid, [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
    ]);
    if (!$ok) {
        ask_form_error('', $errors, $back);
    }
    $me = $controller->getById($cid);
    if ($me) {
        $_SESSION['customer_name'] = $me['customer_name'];
        $_SESSION['customer_email'] = $me['customer_email'];
        if (!empty($me['customer_country'])) {
            ask_set_currency_from_country($me['customer_country']);
        }
    }
    $currencyNote = ' Prices now show in ' . ask_currency_meta()['label'] . '.';
    ask_form_success($back, 'Profile saved.' . $currencyNote);
}

if ($op === 'password') {
    [$ok, $errors] = $controller->changePassword(
        $cid,
        (string) ($_POST['current_password'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password_confirm'] ?? '')
    );
    if (!$ok) {
        ask_form_error('', $errors, $back);
    }
    ask_form_success($back, 'Password updated.');
}

if ($op === 'marketing') {
    $optIn = !empty($_POST['marketing_opt_in']);
    $controller->setMarketingOptIn($cid, $optIn);
    ask_form_success($back, $optIn
        ? 'You will get emails about new prints and offers.'
        : 'Marketing emails turned off.');
}

if ($op === 'delete') {
    if (!ask_rate_limit('account_delete', 5, 900)) {
        ask_form_error('Too many attempts. Please wait and try again.', [], $back);
    }
    $password = (string) ($_POST['password'] ?? '');
    if ($password === '') {
        ask_form_error('Enter your password to delete your account.', ['password' => 'Required.'], $back);
    }
    [$ok, $err] = $controller->deleteWithPassword($cid, $password);
    if (!$ok) {
        ask_form_error($err ?: 'Could not delete account.', [], $back);
    }
    $guestCart = $_SESSION['guest_cart'] ?? null;
    $_SESSION = [];
    session_regenerate_id(true);
    if ($guestCart !== null) {
        $_SESSION['guest_cart'] = $guestCart;
    }
    ask_form_success(BASE_URL . 'index.php', 'Your account has been deleted.');
}

ask_form_error('Unknown action.', [], $back);
