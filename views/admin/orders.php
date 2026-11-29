<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/OrderClass.php';

require_admin();

$model = new OrderClass();
$status = isset(ORDER_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$search = trim((string) ($_GET['q'] ?? ''));
$country = trim((string) ($_GET['country'] ?? ''));
$sort = ($_GET['sort'] ?? '') === 'country' ? 'country' : 'newest';
$orders = $model->listForAdmin($status, $search, $country, $sort);
$countries = $model->countriesUsed();

$pageTitle = 'Shop orders';
$adminActive = 'orders';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Shop orders</h1>

<form class="filter-bar" method="get">
    <select name="status" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach (ORDER_STATUSES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="country" onchange="this.form.submit()">
        <option value="">All countries</option>
        <?php foreach ($countries as $c): ?>
            <option value="<?= e($c) ?>" <?= $country === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" onchange="this.form.submit()">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
        <option value="country" <?= $sort === 'country' ? 'selected' : '' ?>>Sort by country</option>
    </select>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, email or order number">
    <button class="btn btn-outline btn-sm">Filter</button>
</form>

<div class="card">
    <?php if (!$orders): ?><p class="muted">No orders found.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Country</th><th>City</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="order_view.php?id=<?= (int) $o['order_id'] ?>"><?= order_number($o['order_id']) ?></a></td>
                <td><?= ask_admin_datetime($o['created_at']) ?></td>
                <td><?= e($o['customer_name']) ?><br><span class="muted"><?= e($o['customer_email']) ?></span></td>
                <td><?= (int) $o['item_count'] ?></td>
                <td><?= e($o['ship_country'] ?: '—') ?></td>
                <td><?= e($o['ship_city'] ?: $o['area_name']) ?></td>
                <td><?= money($o['total']) ?></td>
                <td><span class="status s-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
