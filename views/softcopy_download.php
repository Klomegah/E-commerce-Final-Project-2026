<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';

$orders = new OrderClass();
$item = $orders->getSoftcopyItem((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''));
if (!$item || !in_array($item['order_status'], ['paid', 'in_production', 'packed', 'shipped', 'delivered', 'on_hold'], true)) {
    ask_not_found();
}

$pageTitle = 'Your softcopy';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Order ' . order_number($item['order_id']), 'url' => BASE_URL . 'views/order.php?id=' . (int) $item['order_id'] . (!empty($item['order_token']) ? '&token=' . urlencode($item['order_token']) : '')],
    ['label' => 'Download', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <div class="panel form-stack">
        <p class="label">Digital download</p>
        <h1 class="h2"><?= e($item['print_title']) ?></h1>
        <p class="muted"><?= e($item['variant_label']) ?> · Order <?= order_number($item['order_id']) ?></p>
        <?php if (!empty($item['softcopy_file_resolved'])): ?>
            <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>actions/softcopy_download_action.php?id=<?= (int) $item['item_id'] ?>&amp;token=<?= e($item['download_token']) ?>">
                Download file
            </a>
        <?php else: ?>
            <p class="hint">This file is being prepared. Email us and we’ll send it directly.</p>
        <?php endif; ?>
        <div class="story">
            <p class="label">Licence</p>
            <p class="muted" style="white-space:pre-wrap"><?= e(ask_softcopy_license_text()) ?></p>
        </div>
        <div class="cta-pair" style="margin-top:20px">
            <a class="btn btn-outline" href="<?= BASE_URL ?>views/order.php?id=<?= (int) $item['order_id'] ?><?= !empty($item['order_token']) ? '&amp;token=' . e($item['order_token']) : '' ?>">Back to order</a>
            <a class="btn btn-outline" href="<?= BASE_URL ?>views/shop.php">Continue shopping</a>
        </div>
        <?php if (is_logged_in()): ?>
            <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/account.php">View my account</a></p>
        <?php else: ?>
            <p class="hint"><a class="text-link" href="<?= BASE_URL ?>index.php">Home</a></p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
