<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_admin();

$orderId = (int) ($_POST['order_id'] ?? 0);
$back = BASE_URL . 'views/admin/order_view.php?id=' . $orderId;

switch ($_POST['op'] ?? '') {
    case 'status':
        $to = (string) ($_POST['status'] ?? '');
        $error = (new OrderController())->changeStatus($orderId, $to, trim($_POST['note'] ?? ''), get_customer_id());
        if ($error) {
            ask_form_error($error, [], $back);
        }
        ask_form_success($back, order_number($orderId) . ' is now ' . order_status_label($to) . '.');
        break;
}
ask_form_error('Unknown action.', [], $back);
