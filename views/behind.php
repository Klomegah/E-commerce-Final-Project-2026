<?php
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
                            <?php if (!empty($r['cover_image'])): ?>
                                <img src="<?= e(print_image_url($r['cover_image'])) ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <div class="behind-blog-fallback" aria-hidden="true"></div>
                            <?php endif; ?>
                        </div>
                        <h2><?= e($r['title']) ?></h2>
                    </a>
                    <?php if (is_admin()): ?>
                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>views/admin/behind_write.php?id=<?= (int) $r['behind_id'] ?>">Edit</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
