<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$reference = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
$res = $reference !== '' ? paystack_verify($reference) : [];
$booking = !empty($res['status']) ? (new BookingController())->confirmPayment($reference, $res['data'] ?? []) : false;

if (!$booking) {
    $_SESSION['error'] = 'Your payment was not completed. You can try again from the same link.';
    redirect(BASE_URL . 'views/services.php');
}

redirect(BASE_URL . 'views/pay.php?id=' . (int) $booking['booking_id'] . '&token=' . $booking['access_token']);
