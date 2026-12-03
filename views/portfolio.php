<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$all = (new SiteClass())->getPortfolio();
$behindModel = new BehindClass();

$portfolioStory = function (array $w) use ($behindModel) {
    $id = (int) ($w['behind_id'] ?? 0);
    if ($id > 0) {
        $direct = $behindModel->getById($id);
        if ($direct && !empty($direct['is_published']) && !empty($direct['slug'])) {
            return $direct;
        }
    }
    $stories = $behindModel->getPublishedLinkingToPortfolio((int) $w['item_id']);
    return $stories[0] ?? null;
};

/* Selected works are only the pieces marked in admin. The rest of the live portfolio is the archive. */
$book = array_slice(array_values(array_filter($all, function ($i) { return $i['is_featured']; })), 0, 12);
$archive = array_values(array_filter($all, function ($i) { return !$i['is_featured']; }));

$categories = [];
foreach ($archive as $i) {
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
<section class="wrap behind-tabs-head portfolio-journal-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php require __DIR__ . '/partials/portfolio_tabs.php'; ?>
</section>

<?php if ($book): ?>
<section class="journal-section" aria-label="Selected works">
    <div class="jsc-root photo-journal" data-journal data-autoplay="1600" tabindex="0"
         role="region" aria-roledescription="carousel" aria-label="Selected works">
        <div class="jsc-top">
            <p class="label jsc-kicker">Selected works</p>
            <?php if ($archive): ?>
            <a class="jsc-archive-link text-link" href="#archive">Archive</a>
            <?php endif; ?>
        </div>

        <div class="jsc-stage" data-jsc-stage>
            <div class="jsc-floor" aria-hidden="true"></div>
            <div class="jsc-view">
                <div class="jsc-scene">
                    <?php foreach ($book as $i => $w):
                        $story = $portfolioStory($w);
                        $img = print_image_url($w['image']);
                        $meta = implode(' · ', array_filter([$w['category'], $w['client'], $w['year_made']]));
                        $storyUrl = $story ? (BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($story['slug'])) : '';
                        $pressLabel = trim((string) ($w['press_label'] ?? ''));
                        $pressUrl = trim((string) ($w['press_url'] ?? ''));
                        ob_start();
                    ?>
                                <div class="jsc-sheet" style="background:#111">
                                    <?php if ($img): ?>
                                        <img class="jsc-bg" src="<?= e($img) ?>" alt="<?= e($w['title']) ?>"
                                             draggable="false" decoding="async">
                                    <?php else: ?>
                                        <?= print_visual([
                                            'image' => $w['image'],
                                            'title' => $w['title'],
                                            'code' => '',
                                            'print_id' => $w['item_id'],
                                            'orientation' => $w['orientation'] ?: 'landscape',
                                        ], 'jsc-bg-fallback') ?>
                                    <?php endif; ?>
                                    <div class="jsc-gutter" aria-hidden="true"></div>
                                </div>
                    <?php
                        $sheetHtml = ob_get_clean();
                    ?>
                        <div class="jsc-item" id="work-<?= (int) $w['item_id'] ?>" data-i="<?= (int) $i ?>" data-jsc-item data-jsc-open
                             data-src="<?= e($img) ?>"
                             data-embed="<?= e(video_embed_url($w['video_url'])) ?>"
                             data-title="<?= e($w['title']) ?>"
                             data-meta="<?= e($meta) ?>"
                             data-text="<?= e($w['description']) ?>"
                             data-story-url="<?= e($storyUrl) ?>"
                             data-story-label="<?= $story ? 'Read about this image' : '' ?>"
                             data-press-url="<?= e($pressUrl) ?>"
                             data-press-label="<?= e($pressLabel) ?>"
                             role="group" aria-roledescription="spread"
                             aria-label="<?= e($w['title']) ?>"
                             aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                            <div class="jsc-page" data-side="l" data-jsc-page>
                                <?= $sheetHtml ?>
                                <div class="jsc-shade" aria-hidden="true"></div>
                            </div>
                            <div class="jsc-page" data-side="r" data-jsc-page>
                                <?= $sheetHtml ?>
                                <div class="jsc-shade" aria-hidden="true"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($archive): ?>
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
        <?php if (!$archive): ?>
            <?php if (!$book): ?><p class="muted">Nothing here yet.</p><?php endif; ?>
        <?php endif; ?>
        <?php foreach ($archive as $w):
            $story = $portfolioStory($w);
            $storyUrl = $story ? (BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($story['slug'])) : '';
        ?>
            <figure class="archive-tile" id="work-<?= (int) $w['item_id'] ?>" data-category="<?= e($w['category_slug']) ?>">
                <button type="button" class="archive-open" data-lightbox
                        data-src="<?= e(print_image_url($w['image'])) ?>"
                        data-embed="<?= e(video_embed_url($w['video_url'])) ?>"
                        data-title="<?= e($w['title']) ?>"
                        data-meta="<?= e(implode(' · ', array_filter([$w['category'], $w['client'], $w['year_made']]))) ?>"
                        data-text="<?= e($w['description']) ?>"
                        data-story-url="<?= e($storyUrl) ?>"
                        data-story-label="<?= $story ? 'Read about this image' : '' ?>"
                        data-press-url="<?= e($w['press_url'] ?? '') ?>"
                        data-press-label="<?= e($w['press_label'] ?? '') ?>">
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
<?php endif; ?>

<div class="lightbox" data-lightbox-box hidden role="dialog" aria-modal="true" aria-label="Work">
    <button type="button" class="lightbox-close" data-lightbox-close aria-label="Close">Close</button>
    <div class="lightbox-inner">
        <div class="lightbox-media" data-lightbox-media></div>
        <div class="lightbox-text">
            <h2 class="h3" data-lightbox-title></h2>
            <p class="label" data-lightbox-meta></p>
            <p class="muted" data-lightbox-desc></p>
            <div class="lightbox-actions" data-lightbox-actions hidden></div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
