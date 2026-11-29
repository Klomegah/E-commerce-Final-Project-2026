<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$all = (new SiteClass())->getPortfolio();

/* Up to five featured works for the top reel. If none are featured, use the newest five. */
$featured = array_values(array_filter($all, function ($i) { return $i['is_featured']; }));
$reel = array_slice($featured ?: $all, 0, 5);

$categories = [];
foreach ($all as $i) {
    if ($i['category_slug']) {
        $categories[$i['category_slug']] = [
            'name' => $i['category'],
            'count' => ($categories[$i['category_slug']]['count'] ?? 0) + 1,
        ];
    }
}

$media = function ($w, $playable) {
    $embed = $playable ? video_embed_url($w['video_url']) : '';
    if ($embed) {
        return '<div class="video-frame"><iframe src="' . e($embed) . '" title="' . e($w['title']) . '" loading="lazy" '
            . 'allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
    }
    return print_visual([
        'image' => $w['image'],
        'title' => $w['title'],
        'code' => '',
        'print_id' => $w['item_id'],
        'orientation' => $w['orientation'] ?: 'landscape',
    ]);
};

$pageTitle = 'Portfolio';
$navActive = 'portfolio';
$portfolioTab = 'images';
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head portfolio-tabs-head">
    <p class="label">Portfolio</p>
    <h1>Images</h1>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>
<?php if ($reel): ?>
<section class="reel-section">
    <div class="reel" data-reel>
        <?php foreach ($reel as $w): ?>
            <article class="reel-item">
                <div class="reel-media"><?= $media($w, true) ?></div>
                <h2 class="reel-title"><?= e($w['title']) ?></h2>
                <p class="label"><?= e(implode(' · ', array_filter([$w['category'], $w['year_made']]))) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (count($reel) > 1): ?>
        <div class="reel-controls">
            <button type="button" class="reel-btn" data-reel-prev aria-label="Previous work">‹</button>
            <button type="button" class="reel-btn" data-reel-next aria-label="Next work">›</button>
        </div>
    <?php endif; ?>
    <p class="cta-center"><a class="btn btn-outline" href="#archive">Explore archive</a></p>
</section>
<?php endif; ?>

<section class="wrap section" id="archive">
    <div class="archive-head-row">
        <h2>Archive</h2>
        <nav class="chip-row" aria-label="Categories">
            <button type="button" class="chip active" data-filter="">All</button>
            <?php foreach ($categories as $slug => $c): ?>
                <button type="button" class="chip" data-filter="<?= e($slug) ?>"><?= e($c['name']) ?></button>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="archive-grid">
        <?php if (!$all): ?>
            <p class="muted">Nothing here yet.</p>
        <?php endif; ?>
        <?php foreach ($all as $w): ?>
            <figure class="archive-tile" id="work-<?= (int) $w['item_id'] ?>" data-category="<?= e($w['category_slug']) ?>">
                <button type="button" class="archive-open" data-lightbox
                        data-src="<?= e(print_image_url($w['image'])) ?>"
                        data-embed="<?= e(video_embed_url($w['video_url'])) ?>"
                        data-title="<?= e($w['title']) ?>"
                        data-meta="<?= e(implode(' · ', array_filter([$w['category'], $w['client'], $w['year_made']]))) ?>"
                        data-text="<?= e($w['description']) ?>">
                    <?= print_visual([
                        'image' => $w['image'],
                        'title' => $w['title'],
                        'code' => '',
                        'print_id' => $w['item_id'],
                        'orientation' => $w['orientation'] ?: 'landscape',
                    ]) ?>
                    <?php if ($w['video_url']): ?><span class="tile-play" aria-label="Film">▶</span><?php endif; ?>
                </button>
                <figcaption>
                    <strong><?= e($w['title']) ?></strong>
                    <span class="label"><?= e($w['year_made'] ?: '') ?></span>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>

<div class="lightbox" data-lightbox-box hidden role="dialog" aria-modal="true" aria-label="Work">
    <button type="button" class="lightbox-close" data-lightbox-close aria-label="Close">×</button>
    <div class="lightbox-inner">
        <div class="lightbox-media" data-lightbox-media></div>
        <div class="lightbox-text">
            <h2 class="h3" data-lightbox-title></h2>
            <p class="label" data-lightbox-meta></p>
            <p class="muted" data-lightbox-desc></p>
        </div>
    </div>
</div>

<section class="band band-accent">
    <div class="wrap band-cta">
        <h2>Like what you see?</h2>
        <div class="cta-pair">
            <a class="btn btn-light" href="<?= BASE_URL ?>views/shop.php">Shop prints</a>
            <a class="btn btn-ghost-light" href="<?= BASE_URL ?>views/services.php#enquire">Work with me</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
