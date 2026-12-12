<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../classes/WishlistClass.php';

if (!ask_rate_limit('login', 30, 900)) {
    ask_form_error('Too many sign-in attempts from this network. Please wait and try again.');
}

$email = trim($_POST['email'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    ask_form_error('Please enter your email and password.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    ask_form_error('Please enter a valid email address.', ['email' => 'Invalid email.']);
}

[$customer, $error] = (new CustomerController())->login($email, $password);
if (!$customer) {
    if ($error === 'Activate your account first. Check your email for the link.') {
        $_SESSION['old_input'] = ['email' => $email];
        ask_form_error(
            'Activate your account first. Check your email, or send a new link below.',
            [],
            BASE_URL . 'views/resend_activation.php'
        );
    }
    ask_form_error($error);
}

unset($_SESSION['pending_login']);
ask_sign_in($customer);
if (is_admin()) {
    ask_log_activity('Signed in', 'Account', '');
}

if (is_customer()) {
    (new CartController())->mergeGuestCart(get_customer_id());
    (new WishlistClass())->mergeGuestIntoCustomer(get_customer_id());
}

$next = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
if ($next === '' || strpos($next, BASE_URL) !== 0 || is_admin()) {
    $next = ask_home_for_role();
}
/* No toast — signed-in state in the header is enough. */
ask_form_success($next, '');
