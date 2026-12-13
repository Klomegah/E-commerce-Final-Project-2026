<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare account page: orders, bookings, and the wishlist.
 *
 * Independent thought and direction:
 * - The CrownCare my-account page was repurposed and kept. Orders and bookings are still listed here.
 * - I added the wishlist after checking that saving a print for later is normal. The admin account does not get one.
 * - Settings stay a separate control. I asked to keep the account icon and put Settings on the account page.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/PresetClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';
require_once __DIR__ . '/../classes/ServiceClass.php';

require_customer();
$orderModel = new OrderClass();
$orders = $orderModel->getForCustomer(get_customer_id());
$presetSales = (new PresetClass())->salesForCustomer(get_customer_id());
$wishlist = (new WishlistClass())->listForCustomer(get_customer_id());
$bookings = (new ServiceClass())->getForCustomer(get_customer_id());

$pageTitle = 'My account';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'My account', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head account-head">
    <div>
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <p class="label">My account</p>
        <h1><?= e($_SESSION['customer_name']) ?></h1>
        <p class="muted"><?= e($_SESSION['customer_email']) ?></p>
    </div>
    <div class="account-head-actions">
        <a class="icon-btn account-settings-link" href="<?= BASE_URL ?>views/account_settings.php" aria-label="Account settings" title="Account settings">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.3.6.9 1 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>
            </svg>
            <span class="account-settings-label">Settings</span>
        </a>
        <a class="btn btn-outline" href="<?= BASE_URL ?>logout.php">Sign out</a>
    </div>
</section>

<section class="wrap section-tight" id="wishlist">
    <h2 class="h3">Wishlist</h2>
    <?php if (!$wishlist): ?>
        <div class="empty panel"><p>No saved prints yet.</p><a class="text-link" href="<?= BASE_URL ?>views/shop.php">Browse the shop</a></div>
    <?php else: ?>
        <div class="panel">
            <?php foreach ($wishlist as $p): ?>
                <div class="summary-row wishlist-row">
                    <span>
                        <a class="text-link" href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($p['slug']) ?>"><?= e($p['title']) ?></a>
                        <span class="muted"> · from <span data-money-ghs="<?= money_ghs($p['from_price'] ?? 0) ?>"><?= money($p['from_price'] ?? 0) ?></span></span>
                    </span>
                    <form action="<?= BASE_URL ?>actions/wishlist_action.php" method="post" data-ajax-form>
                        <?= ask_csrf_field() ?>
                        <input type="hidden" name="op" value="remove">
                        <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
                        <td><?= money_fmt($o['total'], $o['currency'] ?? ASK_BASE_CURRENCY) ?></td>
                        <td class="row-actions"><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>views/order.php?id=<?= (int) $o['order_id'] ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Bookings</h2>
    <?php if (!$bookings): ?>
        <div class="empty panel"><p>No bookings yet.</p><a class="text-link" href="<?= BASE_URL ?>views/services.php">Book a service</a></div>
    <?php else: ?>
        <div class="table-wrap panel">
            <table class="table">
                <thead><tr><th>Ref</th><th>Service</th><th>When</th><th>Status</th><th>Amount</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <?php $when = $b['slot_starts_at'] ?: $b['preferred_date']; ?>
                    <tr>
                        <td><?= booking_number($b['booking_id']) ?></td>
                        <td><?= e($b['service_name']) ?></td>
                        <td><?= $when ? ask_datetime($when) : '—' ?></td>
                        <td><span class="badge badge-outline"><?= e(booking_status_label($b['status'], $b['payment_link_sent_at'] ?? null)) ?></span></td>
                        <td><?php if ($b['amount'] !== null): ?><span data-money-ghs="<?= money_ghs($b['amount']) ?>"><?= money($b['amount']) ?></span><?php else: ?>—<?php endif; ?></td>
                        <td class="row-actions"><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>views/booking.php?id=<?= (int) $b['booking_id'] ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php if ($presetSales): ?>
<section class="wrap section-tight">
    <h2 class="h3">Presets</h2>
    <div class="panel">
        <?php foreach ($presetSales as $s): ?>
            <div class="summary-row">
                <span><?= e($s['preset_title']) ?> <span class="muted">· <?= ask_datetime($s['paid_at']) ?></span></span>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>views/download.php?id=<?= (int) $s['sale_id'] ?>&amp;token=<?= e($s['access_token']) ?>">Download</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
