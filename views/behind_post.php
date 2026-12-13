<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - One story: the cover, the body, the pictures inside it, and the links under it.
 *
 * Independent thought and direction:
 * - A story shows the images the admin placed in it. I reported posts that saved the words and dropped the pictures.
 * - The pictures still have to be there the next day. I uploaded stories in the morning, came back, and they were gone.
 * - A link under the story is a real URL. I removed the forced portfolio, shop, and exhibition choices.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$model = new BehindClass();
$post = $model->getBySlug((string) ($_GET['slug'] ?? ''), !is_admin());
if (!$post) {
    ask_not_found();
}

$pageTitle = $post['title'];
$navActive = 'behind';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Behind The Image', 'url' => BASE_URL . 'views/behind.php'],
    ['label' => $post['title'], 'url' => null],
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
        <?php if (is_admin()): ?>
            <a class="btn btn-edit btn-sm" href="<?= BASE_URL ?>views/admin/behind_write.php?id=<?= (int) $post['behind_id'] ?>">Edit</a>
        <?php endif; ?>
    </header>

    <?php if (!empty($post['cover_image'])): ?>
        <figure class="dispatch-article-cover">
            <img src="<?= e(print_image_url($post['cover_image'])) ?>" alt="">
        </figure>
    <?php endif; ?>

    <section class="behind-body dispatch-article-body">
        <div class="behind-prose"><?= ask_story_body_html($post['body_html']) ?></div>

        <p class="cinema-back"><a class="text-link" href="<?= BASE_URL ?>views/behind.php">← All stories</a></p>
    </section>
</article>
<?php require __DIR__ . '/layout/footer.php'; ?>
