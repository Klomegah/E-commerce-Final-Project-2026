<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../classes/CustomerClass.php';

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

$controller = new CustomerController();
[$customer, $error] = $controller->login($email, $password);
if (!$customer) {
    if ($error === 'Activate your account first.') {
        $pending = (new CustomerClass())->getByEmail($email);
        if ($pending && empty($pending['activated_at'])) {
            $controller->beginPendingActivation((int) $pending['customer_id']);
            $_SESSION['pending_login'] = [
                'email' => $email,
                'password' => $password,
            ];
        }
        ask_form_error(
            'Activate your account first. Type the code from the image.',
            [],
            BASE_URL . 'views/activate.php'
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
}

$next = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
if ($next === '' || strpos($next, BASE_URL) !== 0 || is_admin()) {
    $next = ask_home_for_role();
}
/* No toast — signed-in state in the header is enough. */
ask_form_success($next, '');
