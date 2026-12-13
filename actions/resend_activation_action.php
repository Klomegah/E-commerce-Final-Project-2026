<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - The resend form handler: rate limit, keep the typed email, and return JSON when the form is sent with JavaScript.
 *
 * Independent thought and direction:
 * - Exists because I wanted activation before login, then found the first mail never arrived.
 * - I set the sender myself (Gmail SMTP locally, Brevo on Railway) so this action has a mailbox that can actually send.
 */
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

$redirectUrl = BASE_URL . 'views/resend_activation.php';
$message = 'Check your inbox for the activation link (and spam). Then sign in.';
$_SESSION['success'] = $message;
$_SESSION['old_input'] = ['email' => $email];
if (ask_is_ajax()) {
    ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => $message]);
}
redirect($redirectUrl);
