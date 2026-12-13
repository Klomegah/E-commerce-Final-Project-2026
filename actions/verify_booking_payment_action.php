<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Paystack return URL for a fixed-price booking. Same verify step as the print-order action, then back to the booking link.
 *
 * Independent thought and direction:
 * - A fixed-price service is paid immediately. An enquiry is not. I set that split at the start, when I said fixed prices can take payment and other work waits for a quote.
 * - The verify-before-paid rule is the Paystack flow from CrownCare.
 */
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
