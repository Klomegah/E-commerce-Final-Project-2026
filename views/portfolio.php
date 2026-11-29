<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$all = (new SiteClass())->getPortfolio();
$behindModel = new BehindClass();

/* Selected works for the flipbook. If none are featured, use the newest five. */
$featured = array_values(array_filter($all, function ($i) { return $i['is_featured']; }));
$book = array_slice($featured ?: $all, 0, 8);

$categories = [];
foreach ($all as $i) {
    if ($i['category_slug']) {
        $categories[$i['category_slug']] = [
            'name' => $i['category'],
            'count' => ($categories[$i['category_slug']]['count'] ?? 0) + 1,
        ];
    }
}

$pageTitle = 'Portfolio';
$navActive = 'portfolio';
$portfolioTab = 'images';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Portfolio', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>

<?php if ($book): ?>
<section class="wrap section-tight" aria-label="Selected works">
    <p class="label">Selected works</p>
    <div class="photo-book" data-flipbook>
        <div class="photo-book-shell">
            <div class="st-book" data-st-book>
                <?php
                $n = count($book);
                for ($i = $n - 1; $i >= 0; $i--):
                    $w = $book[$i];
                    $stories = $behindModel->getPublishedLinkingToPortfolio((int) $w['item_id']);
                    $story = $stories[0] ?? null;
                    $embed = video_embed_url($w['video_url']);
                    $z = $n - $i;
                ?>
                    <div class="st-page" data-st-page="<?= $i ?>" style="z-index:<?= (int) $z ?>">
                        <div class="st-face st-face--front">
                            <div class="st-spread">
                                <div class="st-plate">
                                    <?php if ($embed): ?>
                                        <div class="video-frame">
                                            <iframe src="<?= e($embed) ?>" title="<?= e($w['title']) ?>" loading="lazy"
                                                    allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
                                        </div>
                                    <?php else: ?>
                                        <?= print_visual([
                                            'image' => $w['image'],
                                            'title' => $w['title'],
                                            'code' => '',
                                            'print_id' => $w['item_id'],
                                            'orientation' => $w['orientation'] ?: 'landscape',
                                        ]) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="st-colophon">
                                    <p class="label">Plate <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></p>
                                    <h2 class="photo-book-title"><?= e($w['title']) ?></h2>
                                    <p class="photo-book-meta"><?= e(implode(' · ', array_filter([$w['category'], $w['client'], $w['year_made']]))) ?></p>
                                    <?php if ($w['description']): ?>
                                        <p class="photo-book-blurb"><?= e($w['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($story): ?>
                                        <p class="photo-book-deeper">
                                            <a class="text-link" href="<?= BASE_URL ?>views/behind_post.php?slug=<?= urlencode($story['slug']) ?>">
                                                Behind The Image · <?= e($story['title']) ?>
                                            </a>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="st-face st-face--back" aria-hidden="true">
                            <div class="st-back-paper">
                                <span class="label"><?= e($w['title']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="photo-book-bar">
            <button type="button" class="photo-book-nav" data-flip-prev aria-label="Previous plate" disabled>‹</button>
            <p class="photo-book-count"><span data-flip-current>1</span> / <?= count($book) ?></p>
            <button type="button" class="photo-book-nav" data-flip-next aria-label="Next plate" <?= count($book) < 2 ? 'disabled' : '' ?>>›</button>
        </div>
        <p class="cta-center"><a class="btn btn-outline" href="#archive">Explore archive</a></p>
    </div>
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
