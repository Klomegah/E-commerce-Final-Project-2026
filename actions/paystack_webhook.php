<?php
/*
 * Paystack server-to-server notification. Confirms payments even if the
 * shopper closes the tab before returning. Verified by HMAC signature, so
 * the CSRF and upload-size checks in core.php are skipped.
 */
define('ASK_SKIP_CSRF', true);
define('ASK_NO_SESSION', true);
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/PresetController.php';

$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if (!paystack_is_configured() || !hash_equals(hash_hmac('sha512', $body, PAYSTACK_SECRET_KEY), $signature)) {
    http_response_code(401);
    exit;
}

$event = json_decode($body, true);
if (($event['event'] ?? '') === 'charge.success') {
    $reference = (string) ($event['data']['reference'] ?? '');
    $verified = paystack_verify($reference);
    if (!empty($verified['status'])) {
        if (strpos($reference, 'ASKD_') === 0) {
            (new PresetController())->confirmPayment($reference, $verified['data']);
        } elseif (strpos($reference, 'ASKB_') === 0) {
            (new BookingController())->confirmPayment($reference, $verified['data']);
        } elseif (strpos($reference, 'ASK_') === 0) {
            (new OrderController())->confirmPayment($reference, $verified['data']);
        }
    }
}

http_response_code(200);
