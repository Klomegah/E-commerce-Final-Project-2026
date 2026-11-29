<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    ask_form_success(ask_home_for_role());
}

if (!ask_rate_limit('reset_password', 10, 900)) {
    ask_form_error('Too many attempts. Please wait and try again.');
}

$token = trim((string) ($_POST['token'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');

[$ok, $errors] = (new CustomerController())->resetPasswordWithToken($token, $password, $confirm);
if (!$ok) {
    $msg = $errors['_'] ?? 'Please check the form.';
    unset($errors['_']);
    $back = BASE_URL . 'views/reset_password.php' . ($token !== '' ? '?token=' . urlencode($token) : '');
    ask_form_error($msg, $errors, $back);
}

ask_form_success(BASE_URL . 'views/login.php', 'Password updated. You can sign in now.');
