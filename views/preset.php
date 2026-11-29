<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PresetClass.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

$preset = (new PresetClass())->getBySlug((string) ($_GET['slug'] ?? ''));
if (!$preset) {
    ask_not_found();
}
$me = is_logged_in() ? (new CustomerController())->getById(get_customer_id()) : null;

$pageTitle = $preset['title'];
$navActive = 'shop';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Shop', 'url' => BASE_URL . 'views/shop.php'],
    ['label' => 'Presets', 'url' => BASE_URL . 'views/presets.php'],
    ['label' => $preset['title'], 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap print-page">
    <div class="preset-images">
        <figure><?= print_visual(['image' => $preset['image'], 'title' => $preset['title'], 'code' => $preset['code'], 'print_id' => $preset['preset_id'], 'orientation' => 'portrait']) ?>
            <?php if ($preset['after_image']): ?><figcaption class="label">Before</figcaption><?php endif; ?></figure>
        <?php if ($preset['after_image']): ?>
            <figure><?= print_visual(['image' => $preset['after_image'], 'title' => $preset['title'] . ' (after)', 'code' => '', 'print_id' => $preset['preset_id'], 'orientation' => 'portrait']) ?>
                <figcaption class="label">After</figcaption></figure>
        <?php endif; ?>
    </div>

    <div class="print-panel panel">
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <p class="label"><?= e($preset['code']) ?></p>
        <h1 class="h2"><?= e($preset['title']) ?></h1>
        <?php if ($preset['summary']): ?><p class="muted"><?= e($preset['summary']) ?></p><?php endif; ?>
        <p class="price"><?= money($preset['price']) ?></p>
        <?php if ($preset['works_with']): ?><p><span class="badge badge-outline"><?= e($preset['works_with']) ?></span></p><?php endif; ?>

        <?php if (is_admin()): ?>
            <p class="hint">Buying is off for admin accounts.</p>
        <?php elseif (!$preset['file_name']): ?>
            <p class="hint">Available soon.</p>
        <?php else: ?>
            <form class="form-stack" action="<?= BASE_URL ?>actions/preset_buy_action.php" method="post" data-ajax-form>
                <?= ask_csrf_field() ?>
                <input type="hidden" name="preset_id" value="<?= (int) $preset['preset_id'] ?>">
                <label>Name<input name="name" required value="<?= e(ask_old('name', $me['customer_name'] ?? '')) ?>"></label>
                <label>Email<input type="email" name="email" required value="<?= e(ask_old('email', $me['customer_email'] ?? '')) ?>"></label>
                <button class="btn btn-primary btn-block" type="submit">Buy &amp; download</button>
            </form>
        <?php endif; ?>

        <?php if ($preset['description']): ?>
            <div class="story">
                <p class="label">About this preset</p>
                <p><?= nl2br(e($preset['description'])) ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
