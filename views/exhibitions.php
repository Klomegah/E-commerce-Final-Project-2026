<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ExhibitionClass.php';

$rows = (new ExhibitionClass())->getAll(true);

$pageTitle = 'Exhibitions';
$navActive = 'portfolio';
$portfolioTab = 'exhibitions';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Portfolio', 'url' => BASE_URL . 'views/portfolio.php'],
    ['label' => 'Exhibitions', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <p class="label">Portfolio</p>
    <h1>Exhibitions</h1>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>

<section class="wrap exhibitions-page">
    <?php if (!$rows): ?>
        <p class="muted">Coming soon.</p>
    <?php else: ?>
        <ul class="exhibit-list">
            <?php foreach ($rows as $r): ?>
                <li class="exhibit-row" id="exhibit-<?= (int) $r['exhibition_id'] ?>">
                    <span class="exhibit-year"><?= e($r['year_label'] ?: '') ?></span>
                    <div class="exhibit-body">
                        <?php if ($r['url']): ?>
                            <a class="exhibit-title" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                        <?php else: ?>
                            <span class="exhibit-title"><?= e($r['title']) ?></span>
                        <?php endif; ?>
                        <p class="exhibit-meta"><?= e(implode(' · ', array_filter([$r['venue'], $r['location']]))) ?></p>
                        <?php if ($r['note']): ?><p class="muted"><?= e($r['note']) ?></p><?php endif; ?>
                    </div>
                    <?php if ($r['image']): ?>
                        <div class="exhibit-thumb">
                            <img src="<?= e(print_image_url($r['image'])) ?>" alt="">
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
