<?php
/* Paystack sends the shopper back here after paying for prints. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CartController.php';

$reference = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
if ($reference === '') {
    redirect(BASE_URL . 'views/cart.php');
}

$orders = new OrderController();
$res = paystack_verify($reference);
$order = !empty($res['status']) ? $orders->confirmPayment($reference, $res['data'] ?? []) : false;

if (!$order) {
    $orders->markFailed($reference);
    $_SESSION['error'] = 'Your payment was not completed. Your cart is still saved, so you can try again.';
    redirect(BASE_URL . 'views/checkout.php');
}

(new CartController())->clear(get_customer_id());
redirect(BASE_URL . 'views/order.php?id=' . (int) $order['order_id'] . '&token=' . $order['access_token'] . '&thanks=1');
