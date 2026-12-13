<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare order screen: the lines, the address, and the status change.
 *
 * Independent thought and direction:
 * - The CrownCare order view was repurposed and kept, so I can open one order and move its status.
 * - I decided not to send a delivered email. The status can still be updated here. The customer already has the Paystack receipt.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_admin();

$model = new OrderClass();
$order = $model->getById((int) ($_GET['id'] ?? 0));
if (!$order) {
    ask_not_found();
}
$items = $model->getItems($order['order_id']);
$log = $model->getLog($order['order_id']);
$next = array_values(array_diff(ORDER_TRANSITIONS[$order['status']] ?? [], [$order['status']]));
$suggested = order_next_step($order['status']);
$picked = (string) ask_old('status', $suggested ?? '');
if (!in_array($picked, $next, true)) {
    $picked = (string) ($suggested ?? ($next[0] ?? ''));
}
$noteLabel = 'Note for your records';
$noteHint = 'The buyer is not emailed for this step.';
$notePlaceholder = 'Optional. Only saved on this order.';
$noteRequired = false;
if ($picked === 'shipped') {
    $noteLabel = 'Courier name and phone';
    $noteHint = 'Emailed to the buyer, so they have the name and number if they miss the call.';
    $notePlaceholder = 'Ama Mensah, 024 000 0000';
    $noteRequired = true;
} elseif (in_array($picked, ['cancelled', 'refunded'], true)) {
    $noteLabel = 'Note for the buyer';
    $noteHint = 'The buyer is emailed about this change. What you write here is included.';
    $notePlaceholder = 'Optional.';
}
$printSheet = !empty($_GET['sheet']);

$pageTitle = order_number($order['order_id']);
$adminActive = 'orders';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <div>
        <a href="orders.php" class="muted">← Orders</a>
        <h1><?= order_number($order['order_id']) ?> <span class="status s-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></h1>
        <p class="muted">Placed <?= ask_datetime($order['created_at']) ?><?= $order['paid_at'] ? ' · Paid ' . ask_datetime($order['paid_at']) : '' ?></p>
    </div>
    <button class="btn btn-outline btn-sm" onclick="window.print()">Print order sheet</button>
</div>

<div class="admin-cols">
    <section class="card print-sheet">
        <h2>Items for the printer</h2>
        <table class="table">
            <thead><tr><th>Code</th><th>Print</th><th>Size · medium</th><th>Frame</th><th>Qty</th><th>Edition</th><th>Price</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i): ?>
                <tr>
                    <td><strong><?= e($i['print_code']) ?></strong></td>
                    <td><?= e($i['print_title']) ?></td>
                    <td><?= e($i['variant_label']) ?></td>
                    <td><?= e(PRINT_FRAMES[$i['frame']] ?? $i['frame']) ?></td>
                    <td><?= (int) $i['qty'] ?></td>
                    <td><?= e($i['edition_numbers'] ?: '-') ?></td>
                    <td><?= money_fmt($i['unit_price'] * $i['qty'], $order['currency'] ?? ASK_BASE_CURRENCY) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="totals">
            <strong>Total paid <?= money_fmt($order['total'], $order['currency'] ?? ASK_BASE_CURRENCY) ?></strong>
            <?php if (!empty($order['total_ghs']) && strtoupper((string) ($order['currency'] ?? '')) !== ASK_BASE_CURRENCY): ?>
                <span class="muted"> · <?= money_base($order['total_ghs']) ?> studio</span>
            <?php endif; ?>
        </div>
        <h3>Deliver to</h3>
        <p><?= e($order['customer_name']) ?> · <?= e($order['customer_phone']) ?> · <?= e($order['customer_email']) ?><br>
           <?= nl2br(e($order['delivery_address'])) ?><br><?= e(trim(($order['ship_city'] ?? '') . (!empty($order['ship_country']) ? ', ' . $order['ship_country'] : ''), ', ')) ?></p>
    </section>

    <div class="stack no-print">
        <section class="card">
            <h2>Update status</h2>
            <?php if (!$next): ?>
                <p class="muted">No further steps for this order.</p>
            <?php else: ?>
                <form action="<?= BASE_URL ?>actions/admin_order_action.php" method="post" novalidate class="form-stack" data-has-physical="1">
                    <?= ask_csrf_field() ?>
                    <input type="hidden" name="op" value="status">
                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                    <p class="muted">Now: <span class="status s-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></p>
                    <select name="status">
                        <?php foreach ($next as $s): ?>
                            <option value="<?= $s ?>" <?= $s === $picked ? 'selected' : '' ?>><?= e($s === 'paid' ? 'Order received' : order_status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label><?= e($noteLabel) ?>
                        <input name="note" data-order-note <?= $noteRequired ? 'required' : '' ?> maxlength="500"
                               value="<?= e(ask_old('note')) ?>" placeholder="<?= e($notePlaceholder) ?>">
                    </label>
                    <p class="muted" data-order-note-hint><?= e($noteHint) ?></p>
                    <button class="btn btn-primary btn-sm">Update</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>History</h2>
            <ul class="timeline">
                <?php foreach ($log as $l): ?>
                    <li><strong><?= e(order_status_label($l['to_status'])) ?></strong>
                        <span class="muted"><?= ask_datetime($l['created_at']) ?><?= $l['changed_by_name'] ? ' · ' . e($l['changed_by_name']) : '' ?></span>
                        <?php if ($l['note']): ?><br><?= e($l['note']) ?><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
