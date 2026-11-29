<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';

$orders = new OrderClass();
$item = $orders->getSoftcopyItem((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''));
if (!$item || !in_array($item['order_status'], ['paid', 'in_production', 'packed', 'shipped', 'delivered', 'on_hold'], true)) {
    ask_not_found();
}

$pageTitle = 'Your softcopy';
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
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
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
