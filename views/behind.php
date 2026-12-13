<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The story list built from stories saved in admin, with the footer still on the page.
 *
 * Independent thought and direction:
 * - The list is every story the admin has published. I rejected a tree that invented a fixed set of thirteen.
 * - I asked for less harsh black on this page, and I asked for the footer back after a version had removed it.
 * - Covers have to be the uploaded photographs. I opened the live site and they were missing.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$rows = (new BehindClass())->getPublished();

$pageTitle = 'Behind The Image';
$navActive = 'behind';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Behind The Image', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Behind The Image</h1>
</section>

<section class="wrap section-tight">
    <?php if (!$rows): ?>
        <p class="muted">Stories coming soon.</p>
    <?php else: ?>
        <div class="behind-blog-grid">
            <?php foreach ($rows as $r): ?>
                <?php $url = BASE_URL . 'views/behind_post.php?slug=' . rawurlencode((string) $r['slug']); ?>
                <article class="behind-blog-card">
                    <a href="<?= e($url) ?>">
                        <div class="behind-blog-media">
                            <?php $cover = ask_story_cover($r); ?>
                            <?php if ($cover !== ''): ?>
                                <img src="<?= e(print_image_url($cover)) ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <div class="behind-blog-fallback" aria-hidden="true"></div>
                            <?php endif; ?>
                        </div>
                        <h2><?= e($r['title']) ?></h2>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
