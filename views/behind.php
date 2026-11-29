<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$rows = (new BehindClass())->getPublished();
$featured = $rows[0] ?? null;
$rest = $featured ? array_slice($rows, 1) : [];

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
    <div class="dispatch">
        <?php if (!$featured): ?>
            <p class="muted dispatch-empty">Stories coming soon.</p>
        <?php else: ?>

            <article class="dispatch-lead">
                <a class="dispatch-lead-media" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($featured['slug']) ?>">
                    <?php if ($featured['cover_image']): ?>
                        <img src="<?= e(print_image_url($featured['cover_image'])) ?>" alt="">
                    <?php else: ?>
                        <div class="dispatch-fallback" aria-hidden="true"></div>
                    <?php endif; ?>
                </a>
                <div class="dispatch-lead-copy">
                    <h1 class="dispatch-lead-title">
                        <a href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($featured['slug']) ?>"><?= e($featured['title']) ?></a>
                    </h1>
                    <?php if ($featured['excerpt']): ?>
                        <p class="dispatch-excerpt"><?= e($featured['excerpt']) ?></p>
                    <?php endif; ?>
                    <p class="dispatch-cta">
                        <a class="btn btn-outline" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($featured['slug']) ?>">Read story</a>
                    </p>
                </div>
            </article>

            <?php if ($rest): ?>
                <div class="dispatch-list-head">
                    <h2 class="h3">More stories</h2>
                </div>
                <ul class="dispatch-list">
                    <?php foreach ($rest as $r): ?>
                        <li>
                            <a class="dispatch-row" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($r['slug']) ?>">
                                <div class="dispatch-row-media">
                                    <?php if ($r['cover_image']): ?>
                                        <img src="<?= e(print_image_url($r['cover_image'])) ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <div class="dispatch-fallback" aria-hidden="true"></div>
                                    <?php endif; ?>
                                </div>
                                <div class="dispatch-row-copy">
                                    <h3><?= e($r['title']) ?></h3>
                                    <?php if ($r['excerpt']): ?>
                                        <p><?= e($r['excerpt']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="dispatch-row-go" aria-hidden="true">→</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
