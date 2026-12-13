<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The page a paid preset sale opens, with the file behind the token.
 *
 * Independent thought and direction:
 * - The file is offered only after Paystack has verified that sale. Same rule as the CrownCare order.
 * - I needed this link to keep working. After a reload, files on the host were getting wiped.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PresetController.php';

$id = (int) ($_GET['id'] ?? 0);
$token = (string) ($_GET['token'] ?? '');
$sale = (new PresetController())->getPaidSale($id, $token);
if (!$sale) {
    ask_not_found();
}

$pageTitle = 'Your download';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Presets', 'url' => BASE_URL . 'views/presets.php'],
    ['label' => 'Download', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <div class="panel form-stack">
        <p class="label">Thank you</p>
        <h1 class="h2"><?= e($sale['preset_title']) ?></h1>
        <p class="muted">Paid <?= money_fmt($sale['amount'], $sale['currency'] ?? ASK_BASE_CURRENCY) ?></p>
        <?php if ($sale['file_name']): ?>
            <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>actions/download_action.php?id=<?= (int) $sale['sale_id'] ?>&amp;token=<?= e($token) ?>">Download <?= e($sale['file_original'] ?: 'file') ?></a>
        <?php endif; ?>
        <?php if ($sale['works_with']): ?><p class="hint">Works with: <?= e($sale['works_with']) ?></p><?php endif; ?>
        <div class="cta-pair" style="margin-top:20px">
            <a class="btn btn-outline" href="<?= BASE_URL ?>views/presets.php">More presets</a>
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
