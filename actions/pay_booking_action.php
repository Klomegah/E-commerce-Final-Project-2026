<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Starts Paystack for a booking the customer already holds a private link for.
 *
 * Independent thought and direction:
 * - I separated two cases after I was unsure which one the studio uses: a fixed service pays now, and a quoted job is paid from the link the admin sends.
 * - The link is tied to the booking id and token so it is not a public checkout.
 */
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
