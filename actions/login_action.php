<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

$email = trim($_POST['email'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    ask_form_error('Please enter your email and password.');
}

[$customer, $error] = (new CustomerController())->login($email, $password);
if (!$customer) {
    ask_form_error($error);
}

ask_sign_in($customer);
if (is_admin()) {
    ask_log_activity('Signed in', 'Account', '');
}

if (is_customer()) {
    (new CartController())->mergeGuestCart(get_customer_id());
}

$next = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
if ($next === '' || strpos($next, BASE_URL) !== 0 || is_admin()) {
    $next = ask_home_for_role();
}
ask_form_success($next, 'Welcome back, ' . $customer['customer_name'] . '.');
