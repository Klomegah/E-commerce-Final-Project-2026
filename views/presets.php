<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PresetClass.php';

$presets = (new PresetClass())->getActive();

$pageTitle = 'Presets & recipes';
$navActive = 'shop';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Shop', 'url' => BASE_URL . 'views/shop.php'],
    ['label' => 'Presets', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Presets &amp; recipes</h1>
    <p class="lede">The colour and tone behind my photographs, ready to use in Lightroom or on your camera. Instant download after payment.</p>
    <nav class="chip-row shop-tabs" aria-label="Shop">
        <a class="chip" href="<?= BASE_URL ?>views/shop.php">Prints</a>
        <a class="chip active" href="<?= BASE_URL ?>views/presets.php">Presets &amp; recipes</a>
    </nav>
</section>

<section class="wrap section-tight">
    <?php if (!$presets): ?>
        <div class="empty"><p>Presets are coming soon.</p></div>
    <?php else: ?>
        <div class="preset-grid">
            <?php foreach ($presets as $p): ?>
                <a class="preset-card" href="<?= BASE_URL ?>views/preset.php?slug=<?= e($p['slug']) ?>">
                    <?= print_visual(['image' => $p['image'], 'title' => $p['title'], 'code' => $p['code'], 'print_id' => $p['preset_id'], 'orientation' => 'portrait']) ?>
                    <div class="preset-meta">
                        <strong><?= e($p['title']) ?></strong>
                        <span><?= money($p['price']) ?></span>
                    </div>
                    <?php if ($p['works_with']): ?><span class="label"><?= e($p['works_with']) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
