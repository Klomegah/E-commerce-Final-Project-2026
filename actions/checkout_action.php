<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Delivery validation and the hand-off to Paystack, refactored from the CrownCare checkout and payment action.
 *
 * Independent thought and direction:
 * - Checkout is a flow I had already built: name, email, phone, address, then Paystack. Card details stay on Paystack.
 * - Country is on the form because I wanted the price to follow the destination country, after the client asked for that and I used 1nri.store as the reference.
 * - An admin cannot check out. I set that after I saw the admin account could still reach the cart.
 */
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
