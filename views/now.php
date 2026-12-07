<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/NowClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$model = new NowClass();
$films = $model->getAll(true);
$settings = (new SiteClass())->getSettings();
$intro = trim($settings['now_body'] ?? '');

$pageTitle = 'Narrating Our Waka (NOW)';
$navActive = 'now';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Narrating Our Waka (NOW)', 'url' => null],
];
require __DIR__ . '/layout/header.php';

$films = array_values(array_filter($films, function ($film) {
    return now_film_href($film['youtube_url'] ?? '') !== '';
}));
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Narrating Our Waka <span class="now-mark">(NOW)</span></h1>
    <?php if ($intro !== ''): ?>
        <div class="now-intro"><?= nl2br(e($intro)) ?></div>
    <?php endif; ?>
</section>

<section class="wrap section-tight">
    <?php if (!$films): ?>
        <p class="muted">Nothing here yet.</p>
    <?php else: ?>
        <ul class="now-grid">
            <?php foreach ($films as $film):
                $embed = video_embed_url($film['youtube_url']);
                $watch = now_film_href($film['youtube_url']);
            ?>
                <li class="now-card">
                    <div class="now-player">
                        <iframe
                            src="<?= e($embed) ?>"
                            title="<?= e($film['title']) ?>"
                            loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                        ></iframe>
                    </div>
                    <h2>
                        <?php if ($watch): ?>
                            <a href="<?= e($watch) ?>" target="_blank" rel="noopener"><?= e($film['title']) ?></a>
                        <?php else: ?>
                            <?= e($film['title']) ?>
                        <?php endif; ?>
                    </h2>
                    <?php if (trim($film['description'] ?? '') !== ''): ?>
                        <p><?= e($film['description']) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
