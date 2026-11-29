<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/PresetClass.php';

require_customer();
$orderModel = new OrderClass();
$orders = $orderModel->getForCustomer(get_customer_id());
$softcopies = $orderModel->softcopyForCustomer(get_customer_id());
$presetSales = (new PresetClass())->salesForCustomer(get_customer_id());

$pageTitle = 'My account';
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head account-head">
    <div>
        <p class="label">My account</p>
        <h1><?= e($_SESSION['customer_name']) ?></h1>
        <p class="muted"><?= e($_SESSION['customer_email']) ?></p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>logout.php">Sign out</a>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Orders</h2>
    <?php if (!$orders): ?>
        <div class="empty panel"><p>No orders yet.</p><a class="text-link" href="<?= BASE_URL ?>views/shop.php">Browse prints</a></div>
    <?php else: ?>
        <div class="table-wrap panel">
            <table class="table">
                <thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= order_number($o['order_id']) ?></td>
                        <td><?= ask_date($o['created_at']) ?></td>
                        <td><span class="badge badge-outline"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td><?= money($o['total']) ?></td>
                        <td><a class="text-link" href="<?= BASE_URL ?>views/order.php?id=<?= (int) $o['order_id'] ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php if ($softcopies): ?>
<section class="wrap section-tight">
    <h2 class="h3">Softcopy downloads</h2>
    <div class="panel">
        <?php foreach ($softcopies as $s): ?>
            <div class="summary-row">
                <span><?= e($s['print_title']) ?> <span class="muted">· <?= e($s['variant_label']) ?> · <?= ask_datetime($s['paid_at']) ?></span></span>
                <a class="text-link" href="<?= BASE_URL ?>views/softcopy_download.php?id=<?= (int) $s['item_id'] ?>&amp;token=<?= e($s['download_token']) ?>">Download</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($presetSales): ?>
<section class="wrap section-tight">
    <h2 class="h3">Presets</h2>
    <div class="panel">
        <?php foreach ($presetSales as $s): ?>
            <div class="summary-row">
                <span><?= e($s['preset_title']) ?> <span class="muted">· <?= ask_datetime($s['paid_at']) ?></span></span>
                <a class="text-link" href="<?= BASE_URL ?>views/download.php?id=<?= (int) $s['sale_id'] ?>&amp;token=<?= e($s['access_token']) ?>">Download</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
