<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Admin sends a Paystack link for an agreed amount, or updates status and notes. Paid and awaiting-payment are not set by hand.
 *
 * Independent thought and direction:
 * - I was unsure whether a quoted job is paid on the spot or from a link. I decided the admin types the agreed amount and sends a Paystack link.
 * - If Railway cannot send the mail, the action still keeps the link so it can be copied. I hit that when activation mail was already failing.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';

require_admin();

$id = (int) ($_POST['booking_id'] ?? 0);
$back = BASE_URL . 'views/admin/booking_view.php?id=' . $id;
$services = new ServiceClass();

switch ($_POST['op'] ?? '') {
    case 'send_link':
        $amount = (float) ($_POST['amount'] ?? 0);
        if ($amount <= 0) {
            ask_form_error('Enter the agreed amount before sending the payment link.', [], $back);
        }
        [$sent, $error] = (new BookingController())->sendPaymentLink($id, $amount, trim($_POST['amount_note'] ?? ''));
        if ($error) {
            ask_form_error($error, [], $back);
        }
        ask_form_success($back, $sent
            ? 'Payment link emailed.'
            : 'Payment link created, but the email could not be sent from this server. Copy the link below and send it yourself.');
        break;
    case 'status':
        $status = (string) ($_POST['status'] ?? '');
        if (!isset(BOOKING_STATUSES[$status]) || in_array($status, ['paid', 'awaiting_payment'], true)) {
            ask_form_error('Choose a valid status.', [], $back);
        }
        $services->setStatus($id, $status);
        ask_form_success($back, 'Status updated.');
        break;
    case 'notes':
        $services->setNotes($id, trim($_POST['admin_notes'] ?? ''));
        ask_form_success($back, 'Notes saved.');
        break;
}
ask_form_error('Unknown action.', [], $back);
