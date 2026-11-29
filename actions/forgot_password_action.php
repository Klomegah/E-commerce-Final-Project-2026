<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    ask_form_success(ask_home_for_role());
}

if (!ask_rate_limit('forgot_password', 5, 900)) {
    ask_form_error('Too many reset requests. Please wait a few minutes and try again.');
}

$email = trim($_POST['email'] ?? '');
[$okEmail, $err] = (new CustomerController())->requestPasswordReset($email);
if ($err !== '') {
    ask_form_error($err, ['email' => $err]);
}

$msg = 'If that email is registered, a reset link is on its way. Check your inbox (and spam).';
if (ASK_IS_LOCAL) {
    $msg .= ' On local XAMPP, open logs/mail.log for the link.';
}
ask_form_success(BASE_URL . 'views/login.php', $msg);
