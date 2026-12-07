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

/* Every uploaded work is on the page. */
$works = array_values($all);

$pageTitle = 'Portfolio';
$navActive = 'portfolio';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Portfolio', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head portfolio-journal-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Portfolio</h1>
</section>

<?php if (!$works): ?>
<section class="wrap section">
    <p class="muted">Nothing here yet.</p>
</section>
<?php else: ?>
<section class="journal-section" aria-label="Portfolio">
    <div class="jsc-root photo-journal" data-journal tabindex="0"
         role="region" aria-roledescription="carousel" aria-label="Portfolio. Swipe to move between works.">
        <div class="jsc-top">
            <?php if (count($works) > 1): ?>
            <p class="label jsc-kicker">Swipe</p>
            <?php endif; ?>
        </div>

        <div class="jsc-stage" data-jsc-stage>
            <?php if (count($works) > 1): ?>
            <button type="button" class="jsc-nav jsc-nav-prev" data-jsc-prev aria-label="Previous work">←</button>
            <button type="button" class="jsc-nav jsc-nav-next" data-jsc-next aria-label="Next work">→</button>
            <?php endif; ?>
            <div class="jsc-floor" aria-hidden="true"></div>
            <div class="jsc-view">
                <div class="jsc-scene">
                    <?php foreach ($works as $i => $w):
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
