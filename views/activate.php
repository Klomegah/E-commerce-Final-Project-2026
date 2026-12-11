<?php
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
