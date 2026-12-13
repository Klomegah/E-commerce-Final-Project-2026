<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Narrating Our Waka: the films fill the page, and a title opens the video.
 *
 * Independent thought and direction:
 * - I named this Narrating Our Waka (NOW). In the menu it is capitals, and the letters are the same size as the other items.
 * - I removed the line that said the page was only for YouTube. A live stream was rejected, so any film link is allowed.
 * - The film fills the screen. I did not want it sitting in a small frame with empty space around it.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/NowClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$model = new NowClass();
$films = $model->getAll();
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
                $watch = now_film_href($film['youtube_url']);
                $player = now_player($film['youtube_url']);
                $shape = $player['shape'] === 'wide' ? '' : ' is-' . $player['shape'];
            ?>
                <li class="now-card">
                    <div class="now-player<?= e($shape) ?>">
                        <?php if ($player['type'] === 'iframe'): ?>
                            <iframe
                                src="<?= e($player['src']) ?>"
                                title="<?= e($film['title']) ?>"
                                loading="lazy"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allowfullscreen
                            ></iframe>
                        <?php elseif ($player['type'] === 'video'): ?>
                            <video src="<?= e($player['src']) ?>" controls playsinline preload="metadata" title="<?= e($film['title']) ?>"></video>
                        <?php else: ?>
                            <a class="now-open" href="<?= e($watch) ?>" target="_blank" rel="noopener">Watch</a>
                        <?php endif; ?>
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
