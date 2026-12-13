<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare order page: the lines, the status, and the receipt after Paystack returns.
 *
 * Independent thought and direction:
 * - The CrownCare customer order page was repurposed and kept. It only opens after Paystack has checked the reference.
 * - If payment fails, the cart is still there. I wanted the customer to try again without rebuilding the order.
 * - I decided a paid print does not need a separate delivered email. The receipt from Paystack is the mail.
 */
/* Order tracking. Guests open it from the link in their email; customers from My Account. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

if (is_admin()) {
    redirect(BASE_URL . 'views/admin/order_view.php?id=' . (int) ($_GET['id'] ?? 0));
}

$orders = new OrderController();
$order = $orders->getForViewer((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''), get_customer_id());
if (!$order) {
    ask_not_found();
}
$items = $orders->getItems($order['order_id']);
$courierNote = '';
if ($order['status'] === 'shipped') {
    foreach (array_reverse($orders->getLog($order['order_id'])) as $entry) {
        if (($entry['to_status'] ?? '') === 'shipped' && trim((string) ($entry['note'] ?? '')) !== '') {
            $courierNote = trim($entry['note']);
            break;
        }
    }
}
$step = order_progress_index($order['status']);
$firstName = strtok($order['customer_name'], ' ');

$pageTitle = 'Order ' . order_number($order['order_id']);
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => is_logged_in() ? 'My account' : 'Shop', 'url' => is_logged_in() ? BASE_URL . 'views/account.php' : BASE_URL . 'views/shop.php'],
    ['label' => order_number($order['order_id']), 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php if (!empty($_GET['thanks'])): ?>
        <p class="label">Payment received</p>
        <h1>Thank you, <?= e($firstName) ?>.</h1>
        <p class="lede">Your order <?= order_number($order['order_id']) ?> is confirmed. Bookmark this page to follow it.</p>
    <?php else: ?>
        <p class="label">Order</p>
        <h1><?= order_number($order['order_id']) ?></h1>
    <?php endif; ?>
</section>

<section class="wrap section-tight">
    <div class="panel" data-live-order>
        <?php if ($step >= 0): ?>
            <ol class="progress">
                <?php $n = 0; foreach (ORDER_PROGRESS as $label): ?>
                    <li class="<?= $n <= $step ? 'done' : '' ?>"><?= e($label) ?></li>
                <?php $n++; endforeach; ?>
            </ol>
        <?php endif; ?>
        <p><span class="label">Status</span> <strong><?= e(order_status_label($order['status'])) ?></strong></p>
        <?php if ($courierNote !== ''): ?>
            <p><span class="label">Courier</span> <strong><?= e($courierNote) ?></strong></p>
            <p class="muted">They will call you. You pay the courier directly.</p>
        <?php endif; ?>
    </div>

    <div class="cart-layout">
        <div class="panel">
            <?php foreach ($items as $i): ?>
                <div class="summary-item">
                    <div class="summary-thumb"><?= print_visual(['image' => $i['image'], 'title' => $i['print_title'], 'code' => '', 'print_id' => (int) $i['print_id'], 'orientation' => 'square']) ?></div>
                    <div>
                        <strong><?= e($i['print_title']) ?></strong> × <?= (int) $i['qty'] ?><br>
                        <span class="muted"><?= e($i['variant_label']) ?> · <?= e(PRINT_FRAMES[$i['frame']] ?? 'Unframed') ?></span>
                        <?php if ($i['edition_numbers']): ?><br><span class="label">Edition <?= e($i['edition_numbers']) ?></span><?php endif; ?>
                    </div>
                    <span><?= money_fmt($i['unit_price'] * $i['qty'], $order['currency'] ?? ASK_BASE_CURRENCY) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <aside class="panel summary">
            <div class="summary-row total"><span>Total paid</span><span><?= money_fmt($order['total'], $order['currency'] ?? ASK_BASE_CURRENCY) ?></span></div>
            <p class="label">Delivering to</p>
            <p><?= e($order['customer_name']) ?><br><?= nl2br(e($order['delivery_address'])) ?><br><?= e(trim(($order['ship_city'] ?? '') . (!empty($order['ship_country']) ? ', ' . $order['ship_country'] : ''), ', ')) ?><br><?= e($order['customer_phone']) ?></p>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-primary" href="<?= BASE_URL ?>views/shop.php">Continue shopping</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>index.php">Home</a>
            </div>
            <?php if (is_logged_in()): ?>
                <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/account.php">View my account</a></p>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
