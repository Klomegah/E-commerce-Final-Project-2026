<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Status change for a print order, refactored from the CrownCare update-order-status action.
 *
 * Independent thought and direction:
 * - The CrownCare admin action for moving an order through statuses was repurposed and kept.
 * - I decided a paid print does not need a separate "delivered" email, because the customer already has the receipt from Paystack.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_admin();

$orderId = (int) ($_POST['order_id'] ?? 0);
$back = BASE_URL . 'views/admin/order_view.php?id=' . $orderId;

switch ($_POST['op'] ?? '') {
    case 'status':
        $to = trim((string) ($_POST['status'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $errors = [];
        if ($orderId < 1) {
            $errors['order_id'] = 'Order not found.';
        }
        if ($to === '') {
            $errors['status'] = 'Choose a status.';
        }
        if (mb_strlen($note) > 500) {
            $errors['note'] = 'Keep this note under 500 characters.';
        }
        if ($to === 'shipped') {
            $issue = ask_courier_note_issue($note);
            if ($issue !== '') {
                $errors['note'] = $issue;
            }
        }
        ask_reject($errors, $back);
        $error = (new OrderController())->changeStatus($orderId, $to, $note, get_customer_id());
        if ($error) {
            $field = stripos($error, 'courier') !== false ? 'note' : 'status';
            ask_form_error($error, [$field => $error], $back);
        }
        ask_form_success($back, order_number($orderId) . ' is now ' . order_status_label($to) . '.');
        break;
}
ask_form_error('Unknown action.', [], $back);
