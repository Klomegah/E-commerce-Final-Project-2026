<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$model = new BehindClass();
$post = $model->getBySlug((string) ($_GET['slug'] ?? ''), !is_admin());
if (!$post) {
    ask_not_found();
}
$links = $model->getResolvedLinks((int) $post['behind_id']);

$pageTitle = $post['title'];
$navActive = 'portfolio';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Behind The Image', 'url' => BASE_URL . 'views/behind.php'],
];
require __DIR__ . '/layout/header.php';
?>
<article class="wrap dispatch-article">
    <section class="behind-tabs-head">
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <?php if (!$post['is_published']): ?><p class="label">Draft preview</p><?php endif; ?>
    </section>

    <header class="dispatch-article-head">
        <h1><?= e($post['title']) ?></h1>
    </header>

    <?php if ($post['cover_image']): ?>
        <figure class="dispatch-article-cover">
            <img src="<?= e(print_image_url($post['cover_image'])) ?>" alt="">
        </figure>
    <?php endif; ?>

    <section class="behind-body dispatch-article-body">
        <div class="behind-prose"><?= $post['body_html'] ?></div>

        <?php if ($links): ?>
            <div class="go-deeper">
                <p class="label">Related</p>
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

        <p class="cinema-back"><a class="text-link" href="<?= BASE_URL ?>views/behind.php">← All stories</a></p>
    </section>
</article>
<?php require __DIR__ . '/layout/footer.php'; ?>
