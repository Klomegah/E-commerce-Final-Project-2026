<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$rows = (new BehindClass())->getPublished();
$featured = $rows[0] ?? null;
$rest = $featured ? array_slice($rows, 1) : [];

$behindMeta = static function (array $r) {
    $parts = [];
    if (!empty($r['published_at'])) {
        $parts[] = strtoupper(date('M j', strtotime($r['published_at'] . ' UTC')));
    }
    $parts[] = strtoupper(ASK_OWNER_NAME);
    return implode(' · ', $parts);
};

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
<section class="wrap page-head behind-tabs-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>

<?php if (!$featured): ?>
<section class="wrap section-tight">
    <p class="muted">Stories coming soon.</p>
</section>
<?php else: ?>

<section class="cinema-hero">
    <a class="cinema-hero-media" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($featured['slug']) ?>">
        <?php if ($featured['cover_image']): ?>
            <img src="<?= e(print_image_url($featured['cover_image'])) ?>" alt="">
        <?php else: ?>
            <div class="cinema-hero-fallback" aria-hidden="true"></div>
        <?php endif; ?>
    </a>
    <div class="cinema-hero-card">
        <a href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($featured['slug']) ?>">
            <h1 class="cinema-title"><?= e($featured['title']) ?></h1>
            <?php if ($featured['excerpt']): ?>
                <p class="cinema-sub"><?= e($featured['excerpt']) ?></p>
            <?php endif; ?>
            <p class="cinema-meta"><?= e($behindMeta($featured)) ?></p>
        </a>
    </div>
</section>

<?php if ($rest): ?>
<section class="wrap cinema-recent">
    <div class="cinema-recent-head">
        <h2>Recent</h2>
    </div>
    <div class="cinema-grid">
        <?php foreach ($rest as $r): ?>
            <a class="cinema-tile" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($r['slug']) ?>">
                <div class="cinema-tile-media">
                    <?php if ($r['cover_image']): ?>
                        <img src="<?= e(print_image_url($r['cover_image'])) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="cinema-hero-fallback" aria-hidden="true"></div>
                    <?php endif; ?>
                </div>
                <h3 class="cinema-title"><?= e($r['title']) ?></h3>
                <?php if ($r['excerpt']): ?>
                    <p class="cinema-sub"><?= e($r['excerpt']) ?></p>
                <?php endif; ?>
                <p class="cinema-meta"><?= e($behindMeta($r)) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
