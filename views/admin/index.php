<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare admin home: counts for orders, bookings, and prints.
 *
 * Independent thought and direction:
 * - The CrownCare dashboard was repurposed and kept. I wanted that same kind of first screen for this shop.
 * - From here I asked for a way back to the live site, without a second label saying I was viewing as admin.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/OrderClass.php';
require_once __DIR__ . '/../../classes/ServiceClass.php';
require_once __DIR__ . '/../../classes/CustomerClass.php';
require_once __DIR__ . '/../../classes/StorageClass.php';

require_admin();

$orderModel = new OrderClass();
$serviceModel = new ServiceClass();
$o = $orderModel->countByStatus();
$b = $serviceModel->countByStatus();
$recent = array_slice($orderModel->listForAdmin(), 0, 6);
$newEnquiries = $serviceModel->listBookings('enquiry');
$storage = (new StorageClass())->snapshot();

$pageTitle = 'Dashboard';
$adminActive = 'dashboard';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Dashboard</h1>

<div class="stat-grid">
    <a class="stat" href="orders.php?status=paid"><span class="label">To print</span><strong><?= (int) ($o['paid'] ?? 0) ?></strong></a>
    <a class="stat" href="orders.php?status=in_production"><span class="label">Printing</span><strong><?= (int) ($o['in_production'] ?? 0) + (int) ($o['quality_check'] ?? 0) ?></strong></a>
    <a class="stat" href="orders.php?status=packed"><span class="label">Ready to send</span><strong><?= (int) ($o['packed'] ?? 0) ?></strong></a>
    <a class="stat" href="bookings.php?status=enquiry"><span class="label">New enquiries</span><strong><?= (int) ($b['enquiry'] ?? 0) ?></strong></a>
    <div class="stat"><span class="label">Print revenue</span><strong><?= money($orderModel->paidRevenue()) ?></strong></div>
    <div class="stat"><span class="label">Services revenue</span><strong><?= money($serviceModel->paidRevenue()) ?></strong></div>
    <div class="stat"><span class="label">Customers</span><strong><?= (new CustomerClass())->countCustomers() ?></strong></div>
    <a class="stat<?= $storage['level'] !== 'ok' ? ' stat-alert' : '' ?>" href="storage.php">
        <span class="label">Storage left</span>
        <strong><?= e($storage['left_label']) ?></strong>
        <span class="muted"><?= e($storage['used_label']) ?> used</span>
    </a>
</div>

<div class="admin-cols">
    <section class="card">
        <div class="card-head"><h2>Recent orders</h2><a href="orders.php">All</a></div>
        <?php if (!$recent): ?><p class="muted">No orders yet.</p><?php endif; ?>
        <table class="table">
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><a href="order_view.php?id=<?= (int) $r['order_id'] ?>"><?= order_number($r['order_id']) ?></a></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><span class="status s-<?= e($r['status']) ?>"><?= e(order_status_label($r['status'])) ?></span></td>
                    <td><?= money_fmt($r['total'], $r['currency'] ?? ASK_BASE_CURRENCY) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>
    <section class="card">
        <div class="card-head"><h2>New enquiries</h2><a href="bookings.php">All</a></div>
        <?php if (!$newEnquiries): ?><p class="muted">Nothing new.</p><?php endif; ?>
        <table class="table">
            <?php foreach (array_slice($newEnquiries, 0, 6) as $q): ?>
                <tr>
                    <td><a href="booking_view.php?id=<?= (int) $q['booking_id'] ?>"><?= booking_number($q['booking_id']) ?></a></td>
                    <td><?= e($q['name']) ?></td>
                    <td><?= e($q['service_name']) ?></td>
                    <td class="muted"><?= ask_date($q['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
