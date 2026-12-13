<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The page the activation link opens, then the redirect into sign-in.
 *
 * Independent thought and direction:
 * - This page exists because the lecturer required register, then activate, then log in. CrownCare signed people in immediately.
 * - I tested the link when the email was not arriving, and I set the mailbox that sends it.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    redirect(ask_home_for_role());
}

$token = trim((string) ($_GET['token'] ?? ''));
if ($token === '') {
    redirect(BASE_URL . 'views/resend_activation.php');
}

[$ok, $message] = (new CustomerController())->activateWithToken($token);

if ($ok) {
    $_SESSION['success'] = $message;
} else {
    $_SESSION['error'] = $message;
}

redirect(BASE_URL . 'views/login.php');
