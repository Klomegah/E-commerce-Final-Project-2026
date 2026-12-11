<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/captcha.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    ask_form_success(ask_home_for_role());
}

$back = BASE_URL . 'views/activate.php';

if (!ask_rate_limit('activate_captcha', 20, 900)) {
    ask_form_error('Too many attempts. Please wait a few minutes.', [], $back);
}

$captcha = (string) ($_POST['captcha'] ?? '');
if (!ask_captcha_verify($captcha)) {
    ask_form_error('That code did not match. Try again.', ['captcha' => 'Incorrect.'], $back);
}

[$ok, $err] = (new CustomerController())->activatePendingAccount();
if (!$ok) {
    ask_form_error($err !== '' ? $err : 'Could not activate your account.', [], $back);
}

unset($_SESSION['pending_activation_id']);
/* pending_login (email + password from signup) is kept for the sign-in form. */
/* On-page notice on login — not a corner popup. */
ask_form_success(BASE_URL . 'views/login.php', 'Account activated.');
