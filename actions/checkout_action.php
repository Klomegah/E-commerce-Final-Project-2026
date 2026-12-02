<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CartController.php';

block_admin_purchase();

$details = [
    'name' => trim($_POST['name'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'address' => trim($_POST['address'] ?? ''),
    'city' => trim($_POST['city'] ?? ''),
    'country' => trim($_POST['country'] ?? '') ?: 'Ghana',
];

$errors = [];
if (mb_strlen($details['name']) < 2) {
    $errors['name'] = 'Please enter your name.';
}
if (!filter_var($details['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email so we can send your receipt.';
}
if (!preg_match('/^\+?[0-9 ]{9,16}$/', $details['phone'])) {
    $errors['phone'] = 'Please enter a phone number, e.g. 024 123 4567.';
}
if (mb_strlen($details['address']) < 5) {
    $errors['address'] = 'Please enter a delivery address or landmark.';
}
if (mb_strlen($details['city']) < 2 || mb_strlen($details['city']) > 100) {
    $errors['city'] = 'Please enter your city or town.';
}
if ($details['country'] === '' || !in_array($details['country'], ask_countries(), true)) {
    $errors['country'] = 'Please select the destination country.';
}

$orders = new OrderController();
$cartItems = (new CartController())->getItems(get_customer_id());
$needsLicense = (bool) array_filter($cartItems, static function ($i) {
    return ($i['medium'] ?? '') === 'softcopy';
});
if ($needsLicense && empty($_POST['license_agreed'])) {
    $errors['license_agreed'] = 'Please agree to the softcopy licence before paying.';
}
if ($errors) {
    ask_form_error('', $errors, BASE_URL . 'views/checkout.php');
}

[$orderId, $error] = $orders->createFromCart($details, get_customer_id());
if (!$orderId) {
    ask_form_error($error, [], BASE_URL . 'views/checkout.php');
}

[$url, $error] = $orders->startPayment($orderId);
if ($url === '') {
    ask_form_error($error, [], BASE_URL . 'views/checkout.php');
}

$_SESSION['last_order_id'] = $orderId;
ask_form_success($url);
