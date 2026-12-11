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

$controller->beginPendingActivation((int) $id);
/* Keep signup credentials for the sign-in form after activation. */
$_SESSION['pending_login'] = [
    'email' => trim($_POST['email'] ?? ''),
    'password' => (string) ($_POST['password'] ?? ''),
];
$redirectUrl = BASE_URL . 'views/activate.php';
if (ask_is_ajax()) {
    ask_json(['ok' => true, 'redirect' => $redirectUrl, 'message' => '']);
}
redirect($redirectUrl);
