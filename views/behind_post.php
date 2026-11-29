<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$model = new BehindClass();
$post = $model->getBySlug((string) ($_GET['slug'] ?? ''), !is_admin());
if (!$post) {
    ask_not_found();
}
$links = $model->getResolvedLinks((int) $post['behind_id']);

$metaParts = [];
if (!empty($post['published_at'])) {
    $metaParts[] = strtoupper(date('M j', strtotime($post['published_at'] . ' UTC')));
}
$metaParts[] = strtoupper(ASK_OWNER_NAME);
$metaLine = implode(' · ', $metaParts);

$pageTitle = $post['title'];
$navActive = 'portfolio';
$portfolioTab = 'behind';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Portfolio', 'url' => BASE_URL . 'views/portfolio.php'],
    ['label' => 'Behind The Image', 'url' => BASE_URL . 'views/behind.php'],
    ['label' => $post['title'], 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<article class="behind-post-cinema">
    <section class="wrap behind-tabs-head">
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
        <?php if (!$post['is_published']): ?><p class="label">Draft preview</p><?php endif; ?>
    </section>

    <section class="cinema-hero cinema-hero-article">
        <div class="cinema-hero-media">
            <?php if ($post['cover_image']): ?>
                <img src="<?= e(print_image_url($post['cover_image'])) ?>" alt="">
            <?php else: ?>
                <div class="cinema-hero-fallback" aria-hidden="true"></div>
            <?php endif; ?>
        </div>
        <div class="cinema-hero-card">
            <h1 class="cinema-title"><?= e($post['title']) ?></h1>
            <?php if ($post['excerpt']): ?>
                <p class="cinema-sub"><?= e($post['excerpt']) ?></p>
            <?php endif; ?>
            <p class="cinema-meta"><?= e($metaLine) ?></p>
        </div>
    </section>

    <section class="wrap behind-body cinema-body">
        <div class="behind-prose"><?= $post['body_html'] ?></div>

        <?php if ($links): ?>
            <div class="go-deeper">
                <ul class="link-list">
                    <?php foreach ($links as $link): ?>
                        <li>
                            <a class="text-link" href="<?= e($link['href']) ?>"<?= !empty($link['external']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                <?= e($link['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <p class="cinema-back"><a class="text-link" href="<?= BASE_URL ?>views/behind.php">All stories</a></p>
    </section>
</article>
<?php require __DIR__ . '/layout/footer.php'; ?>
