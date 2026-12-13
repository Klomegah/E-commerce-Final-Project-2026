<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The cover flow: photographs in a row, swipe or use the arrows, and open one without an instruction line.
 *
 * Independent thought and direction:
 * - I picked the cover flow. The current photograph faces forward and the others sit to the side. I sent back a blue page behind it. The colour around the picture is the thing.
 * - The visitor swipes or uses the arrows. I removed "click a picture to read more."
 * - Light mode has to show the colour around the picture. Most of her photographs are warm, and they were disappearing into the background.
 * - There is no archive switch. I told you more than once: once it is uploaded, it is on this page.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/BehindClass.php';

$site = new SiteClass();
$all = $site->getPortfolio();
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

/* Every uploaded work is on the page, ordered so similar colours sit together. */
$works = ask_sort_by_color(array_values($all));
$frameMap = $site->portfolioFrames(array_column($works, 'item_id'));

$pageTitle = 'Images';
$navActive = 'portfolio';
if ($works) {
    $bodyClass = 'has-grade';
}
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Images', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head portfolio-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Images</h1>
</section>

<?php if (!$works): ?>
<section class="wrap section">
    <p class="muted">Nothing here yet.</p>
</section>
<?php else: ?>
<section class="coverflow-section" aria-label="Images">
    <div class="cf-root coverflow" data-coverflow tabindex="0"
         role="region" aria-roledescription="carousel" aria-label="Images">
        <div class="cf-stage" data-cf-stage>
            <div class="cf-floor" aria-hidden="true"></div>
            <div class="cf-view">
                <div class="cf-scene">
                    <?php foreach ($works as $i => $w):
                        $story = $portfolioStory($w);
                        $img = print_image_url($w['image']);
                        $meta = implode(' · ', array_filter([$w['client'], $w['year_made']]));
                        $storyUrl = $story ? (BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($story['slug'])) : '';
                        $pressLabel = trim((string) ($w['press_label'] ?? ''));
                        $pressUrl = trim((string) ($w['press_url'] ?? ''));
                        $set = [];
                        if ($img) {
                            $set[] = $img;
                        }
                        foreach ($frameMap[(int) $w['item_id']] ?? [] as $frame) {
                            $frameUrl = print_image_url($frame['image'] ?? '');
                            if ($frameUrl !== '' && !in_array($frameUrl, $set, true)) {
                                $set[] = $frameUrl;
                            }
                        }
                        ob_start();
                    ?>
                                <div class="cf-sheet" style="background:#111">
                                    <?php if ($img): ?>
                                        <img class="cf-bg" src="<?= e($img) ?>" alt="<?= e($w['title']) ?>"
                                             draggable="false" decoding="async">
                                    <?php else: ?>
                                        <?= print_visual([
                                            'image' => $w['image'],
                                            'title' => $w['title'],
                                            'code' => '',
                                            'print_id' => $w['item_id'],
                                            'orientation' => $w['orientation'] ?: 'landscape',
                                        ], 'cf-bg-fallback') ?>
                                    <?php endif; ?>
                                    <div class="cf-gutter" aria-hidden="true"></div>
                                </div>
                    <?php
                        $sheetHtml = ob_get_clean();
                    ?>
                        <div class="cf-item" id="work-<?= (int) $w['item_id'] ?>" data-i="<?= (int) $i ?>" data-cf-item data-cf-open
                             data-src="<?= e($img) ?>"
                             data-embed="<?= e(video_embed_url($w['video_url'])) ?>"
                             data-title="<?= e($w['title']) ?>"
                             data-meta="<?= e($meta) ?>"
                             data-text="<?= e($w['description']) ?>"
                             data-story-url="<?= e($storyUrl) ?>"
                             data-story-label="<?= $story ? 'Read about this image' : '' ?>"
                             data-press-url="<?= e($pressUrl) ?>"
                             data-press-label="<?= e($pressLabel) ?>"
                             data-frames="<?= e(json_encode($set, JSON_UNESCAPED_SLASHES)) ?>"
                             role="group" aria-roledescription="photograph"
                             aria-label="<?= e($w['title']) ?>"
                             aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                            <div class="cf-page" data-side="l" data-cf-page>
                                <?= $sheetHtml ?>
                                <div class="cf-shade" aria-hidden="true"></div>
                            </div>
                            <div class="cf-page" data-side="r" data-cf-page>
                                <?= $sheetHtml ?>
                                <div class="cf-shade" aria-hidden="true"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (count($works) > 1): ?>
            <button type="button" class="cf-nav cf-nav-prev" data-cf-prev aria-label="Previous work">←</button>
            <button type="button" class="cf-nav cf-nav-next" data-cf-next aria-label="Next work">→</button>
            <?php endif; ?>
            <button type="button" class="cf-open" data-cf-view>View <span aria-hidden="true">→</span></button>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="lightbox work-sheet" data-lightbox-box hidden role="dialog" aria-modal="true" aria-label="Work">
    <button type="button" class="lightbox-close" data-lightbox-close>Close</button>
    <div class="work-sheet-scroll">
        <div class="work-sheet-hero" data-lightbox-media></div>
        <div class="work-sheet-copy">
            <h2 class="h3" data-lightbox-title></h2>
            <p class="label" data-lightbox-meta></p>
            <p class="muted" data-lightbox-desc></p>
            <div class="lightbox-actions" data-lightbox-actions hidden></div>
        </div>
        <div class="work-sheet-set" data-lightbox-set hidden></div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
