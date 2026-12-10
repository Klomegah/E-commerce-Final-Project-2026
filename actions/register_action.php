<?php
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

// Stay signed out until activation. Land on the activate page (resend lives there, not on login).
$email = trim($_POST['email'] ?? '');
$redirectUrl = BASE_URL . 'views/resend_activation.php';
$message = 'Account created. Check your email for the activation link.';
$_SESSION['success'] = $message;
$_SESSION['old_input'] = ['email' => $email];
if (ask_is_ajax()) {
    ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => $message]);
}
redirect($redirectUrl);
