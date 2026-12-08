<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    ask_form_success(ask_home_for_role());
}

if (!ask_rate_limit('resend_activation', 5, 900)) {
    ask_form_error('Too many activation emails requested. Please wait a few minutes and try again.');
}

$email = trim($_POST['email'] ?? '');
[$ok, $err] = (new CustomerController())->requestActivationEmail($email);
if (!$ok) {
    ask_form_error($err, ['email' => $err]);
}

ask_form_success(
    BASE_URL . 'views/login.php',
    'If that email needs activating, a new link is on its way. Check your inbox (and spam), then sign in here.'
);
