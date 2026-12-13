<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Creates an enquiry or a fixed-price booking, starts Paystack, and sends the quoted payment link. Confirming the reference follows the CrownCare payment check.
 *
 * Independent thought and direction:
 * - A fixed price is paid now. Anything else is an enquiry until the studio sends a price. I set that split at the start.
 * - I was unsure whether a quoted job is paid on the spot or from a link. I decided the admin types the amount and this controller sends the Paystack link.
 * - If the server cannot send the mail, the link still exists so it can be copied. I hit that when activation mail was already failing.
 */

require_once __DIR__ . '/../classes/ServiceClass.php';

/*
 * Services. Fixed-price packages are paid online straight away.
 * Custom work starts as an enquiry; Cianeh talks it through by email and,
 * when she is ready, sets a price and sends the payment link from admin.
 */
class BookingController
{
    private $services;

    public function __construct()
    {
        $this->services = new ServiceClass();
    }

    public function createEnquiry($service, array $d, $customerId)
    {
        $id = $this->services->createBooking([
            'service_id' => $service ? (int) $service['service_id'] : null,
            'service_name' => $service ? $service['name'] : 'General enquiry',
            'customer_id' => $customerId,
            'name' => $d['name'],
            'email' => $d['email'],
            'phone' => $d['phone'],
            'message' => $d['message'],
            'preferred_date' => $d['preferred_date'],
            'slot_id' => $d['slot_id'] ?? null,
            'slot_starts_at' => $d['slot_starts_at'] ?? null,
            'status' => 'enquiry',
            'amount' => null,
            'access_token' => bin2hex(random_bytes(32)),
        ]);

        /* Studio gets the lead — Reply-To is the customer so she can answer them. */
        ask_send_mail(
            ASK_CONTACT_EMAIL,
            'New enquiry ' . booking_number($id) . ': ' . ($service['name'] ?? 'General'),
            "From: {$d['name']} <{$d['email']}> {$d['phone']}\nPreferred date: {$d['preferred_date']}\n\n{$d['message']}",
            $d['email']
        );
        /* Customer confirmation — Reply-To is the studio. */
        ask_send_card($d['email'], 'We received your enquiry', [
            'eyebrow' => booking_number($id),
            'title' => 'Hi ' . $d['name'] . ',',
            'preheader' => ASK_OWNER_NAME . ' has your enquiry and will reply by email.',
            'paragraphs' => [
                'Thanks for getting in touch. ' . ASK_OWNER_NAME . ' will reply by email to talk through the details.',
            ],
            'note' => 'Your reference is ' . booking_number($id) . '.',
        ], ASK_CONTACT_EMAIL);
        return $id;
    }

    /** Fixed-price package: create the booking and go straight to Paystack. */
    public function bookFixed($service, array $d, $customerId)
    {
        $id = $this->services->createBooking([
            'service_id' => (int) $service['service_id'],
            'service_name' => $service['name'],
            'customer_id' => $customerId,
            'name' => $d['name'],
            'email' => $d['email'],
            'phone' => $d['phone'],
            'message' => $d['message'],
            'preferred_date' => $d['preferred_date'],
            'slot_id' => $d['slot_id'] ?? null,
            'slot_starts_at' => $d['slot_starts_at'] ?? null,
            'status' => 'awaiting_payment',
            'amount' => (float) $service['price'],
            'access_token' => bin2hex(random_bytes(32)),
        ]);
        return $this->startPayment($this->services->getBooking($id));
    }

    /** Returns [authorizationUrl, error]. */
    public function startPayment($booking)
    {
        if ($booking['status'] !== 'awaiting_payment' || (float) $booking['amount'] <= 0) {
            return ['', 'This booking is not ready for payment.'];
        }
        $reference = paystack_reference('ASKB', $booking['booking_id']);
        $this->services->setReference($booking['booking_id'], $reference);
        $currency = paystack_checkout_currency();
        $this->services->setCurrency($booking['booking_id'], $currency);
        $charge = ask_convert_from_ghs((float) $booking['amount'], $currency);

        $res = paystack_initialize(
            $booking['email'],
            paystack_amount($charge, $currency),
            $reference,
            absolute_url('actions/verify_booking_payment_action.php'),
            ['booking_id' => (int) $booking['booking_id'], 'type' => 'booking', 'currency' => $currency],
            $currency
        );
        if (empty($res['status']) || empty($res['data']['authorization_url'])) {
            return ['', $res['message'] ?? 'Could not start payment.'];
        }
        return [$res['data']['authorization_url'], ''];
    }

    public function confirmPayment($reference, array $paystackData)
    {
        $this->services->begin();
        $b = $this->services->lockBookingByReference($reference);
        if (!$b) {
            $this->services->rollback();
            return false;
        }
        if ($b['status'] !== 'awaiting_payment') {
            $this->services->commit();
            return $b;
        }
        $currency = strtoupper((string) ($b['currency'] ?? (defined('PAYSTACK_CURRENCY') ? PAYSTACK_CURRENCY : 'GHS')));
        $charge = ask_convert_from_ghs((float) $b['amount'], $currency);
        $ok = ($paystackData['status'] ?? '') === 'success'
            && (int) ($paystackData['amount'] ?? 0) === paystack_amount($charge, $currency)
            && strtoupper($paystackData['currency'] ?? '') === $currency;
        if (!$ok) {
            $this->services->rollback();
            return false;
        }
        $this->services->setStatus($b['booking_id'], 'paid');
        $this->services->commit();

        $b = $this->services->getBooking($b['booking_id']);
        $paidLabel = money_fmt($charge, $currency);
        ask_send_card($b['email'], 'Payment received — ' . booking_number($b['booking_id']), [
            'eyebrow' => booking_number($b['booking_id']),
            'title' => 'Hi ' . $b['name'] . ',',
            'preheader' => 'We received ' . $paidLabel . ' for ' . $b['service_name'] . '.',
            'paragraphs' => [
                'We received your payment. ' . ASK_OWNER_NAME . ' will be in touch to confirm the details.',
            ],
            'rows' => [
                [$b['service_name'], $paidLabel],
            ],
        ], ASK_CONTACT_EMAIL);
        ask_send_mail(
            ASK_CONTACT_EMAIL,
            'Booking paid: ' . booking_number($b['booking_id']),
            "{$b['name']} paid " . $paidLabel . " for {$b['service_name']}.",
            $b['email']
        );
        return $b;
    }

    public function paymentUrl($booking)
    {
        return absolute_url('views/pay.php?id=' . (int) $booking['booking_id'] . '&token=' . $booking['access_token']);
    }

    /**
     * Admin: set the agreed price and email the payment link.
     * Nothing is sent automatically; this only runs when Cianeh clicks "Send".
     */
    public function sendPaymentLink($bookingId, $amount, $note)
    {
        $b = $this->services->getBooking($bookingId);
        if (!$b || in_array($b['status'], ['paid', 'confirmed', 'completed'], true)) {
            return [false, 'This booking can\'t receive a payment link.'];
        }
        $this->services->setQuote($bookingId, $amount, $note);
        $b = $this->services->getBooking($bookingId);

        $sent = ask_send_card($b['email'], 'Payment for ' . $b['service_name'], [
            'eyebrow' => 'Ready when you are',
            'title' => 'Hi ' . $b['name'] . ',',
            'preheader' => 'Your payment link for ' . $b['service_name'] . ' is inside.',
            'paragraphs' => [
                'As discussed, here is the payment link for ' . $b['service_name'] . '.',
                'You can pay by mobile money or card.',
            ],
            'rows' => [
                ['Amount', money($b['amount'])],
            ],
            'note' => $note,
            'button' => ['Pay now', $this->paymentUrl($b)],
        ], ASK_CONTACT_EMAIL);
        return [$sent, ''];
    }

    /**
     * Admin follow-up for this enquiry. Sent from the booking page to the
     * address on the booking, and kept on the page so a demo can show it.
     */
    public function sendReply($bookingId, $message)
    {
        $b = $this->services->getBooking($bookingId);
        if (!$b || !filter_var($b['email'], FILTER_VALIDATE_EMAIL)) {
            return [false, 'This booking has no email address to write to.'];
        }
        $message = trim((string) $message);
        if ($message === '') {
            return [false, 'Write a message first.'];
        }
        $subject = 'Re: ' . $b['service_name'] . ' (' . booking_number($b['booking_id']) . ')';
        if (mb_strlen($subject) > 200) {
            $subject = mb_substr($subject, 0, 197) . '...';
        }
        $sent = ask_send_card($b['email'], $subject, [
            'eyebrow' => booking_number($b['booking_id']),
            'title' => 'Hi ' . $b['name'] . ',',
            'preheader' => ASK_OWNER_NAME . ' wrote back about ' . $b['service_name'] . '.',
            'paragraphs' => [
                ASK_OWNER_NAME . ' wrote back about ' . $b['service_name'] . '.',
            ],
            'note' => $message,
        ], ASK_CONTACT_EMAIL);
        $this->services->addBookingReply($bookingId, $subject, $message, $sent);
        return [$sent, ''];
    }
}
