<?php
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
                    <td><?= money($i['unit_price'] * $i['qty']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="totals">
            <strong>Total paid <?= money($order['total']) ?></strong>
        </div>
        <h3>Deliver to</h3>
        <p><?= e($order['customer_name']) ?> · <?= e($order['customer_phone']) ?> · <?= e($order['customer_email']) ?><br>
           <?= e($order['area_name']) ?><br><?= nl2br(e($order['delivery_address'])) ?></p>
    </section>

    <div class="stack no-print">
        <section class="card">
            <h2>Update status</h2>
            <?php if (!$next): ?>
                <p class="muted">No further steps for this order.</p>
            <?php else: ?>
                <form action="<?= BASE_URL ?>actions/admin_order_action.php" method="post" class="form-stack">
                    <?= ask_csrf_field() ?>
                    <input type="hidden" name="op" value="status">
                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                    <p class="muted">Now: <span class="status s-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></p>
                    <select name="status">
                        <?php foreach ($next as $s): ?>
                            <option value="<?= $s ?>" <?= $s === $suggested ? 'selected' : '' ?>><?= e($s === 'paid' ? 'Order received' : order_status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-stack" data-rider-fields>
                        <input name="carrier" placeholder="Courier" value="<?= e($order['carrier']) ?>">
                        <input name="tracking_number" placeholder="Rider phone" value="<?= e($order['tracking_number']) ?>">
                    </div>
                    <input name="note" placeholder="Note (optional)">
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
