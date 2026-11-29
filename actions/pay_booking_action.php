<?php
/* "Pay now" on the payment-link page Cianeh sent. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$booking = (new ServiceClass())->getBookingByToken((int) ($_POST['id'] ?? 0), (string) ($_POST['token'] ?? ''));
if (!$booking) {
    ask_not_found();
}

[$url, $error] = (new BookingController())->startPayment($booking);
if ($url === '') {
    ask_form_error($error);
}
ask_form_success($url);
