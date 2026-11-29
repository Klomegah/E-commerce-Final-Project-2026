<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$rows = (new BehindClass())->getPublished();

$pageTitle = 'Behind The Image';
$navActive = 'portfolio';
$portfolioTab = 'behind';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Portfolio', 'url' => BASE_URL . 'views/portfolio.php'],
    ['label' => 'Behind The Image', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>

<section class="wrap section-tight">
    <?php if (!$rows): ?>
        <p class="muted">Stories coming soon.</p>
    <?php else: ?>
        <div class="behind-blog-grid">
            <?php foreach ($rows as $r): ?>
                <?php $url = BASE_URL . 'views/behind_post.php?slug=' . rawurlencode((string) $r['slug']); ?>
                <a class="behind-blog-card" href="<?= e($url) ?>">
                    <div class="behind-blog-media">
                        <?php if (!empty($r['cover_image'])): ?>
                            <img src="<?= e(print_image_url($r['cover_image'])) ?>" alt="" loading="lazy" decoding="async">
                        <?php else: ?>
                            <div class="behind-blog-fallback" aria-hidden="true"></div>
                        <?php endif; ?>
                    </div>
                    <h2><?= e($r['title']) ?></h2>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
