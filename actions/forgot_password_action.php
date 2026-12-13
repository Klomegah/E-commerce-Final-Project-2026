<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Rate limit and the same-response message, refactored from the CrownCare forgot-password action.
 *
 * Independent thought and direction:
 * - The CrownCare password reset was repurposed and kept. You still get an email.
 * - The reply does not say whether the email exists. I checked that wording on the local login page, including the note to look in logs/mail.log on XAMPP.
 */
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

ask_form_success(
    BASE_URL . 'views/login.php',
    'If that email is registered, a reset link is on its way. Check your inbox (and spam).'
);
