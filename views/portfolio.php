<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The journal spread: two photographs to a view, turn the page, and open one without an instruction line.
 *
 * Independent thought and direction:
 * - I picked the journal-spread reference. The book reads as a book. I sent back a blue page behind it. The book is the blue thing.
 * - Two photographs to a spread. The visitor turns it. I removed "click a picture to read more."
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
<section class="wrap behind-tabs-head portfolio-journal-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Images</h1>
</section>

<?php if (!$works): ?>
<section class="wrap section">
    <p class="muted">Nothing here yet.</p>
</section>
<?php else: ?>
<section class="journal-section" aria-label="Images">
    <div class="jsc-root photo-journal" data-journal tabindex="0"
         role="region" aria-roledescription="carousel" aria-label="Images">
        <div class="jsc-stage" data-jsc-stage>
            <div class="jsc-floor" aria-hidden="true"></div>
            <div class="jsc-view">
                <div class="jsc-scene">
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
                             data-frames="<?= e(json_encode($set, JSON_UNESCAPED_SLASHES)) ?>"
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
            <?php if (count($works) > 1): ?>
            <button type="button" class="jsc-nav jsc-nav-prev" data-jsc-prev aria-label="Previous work">←</button>
            <button type="button" class="jsc-nav jsc-nav-next" data-jsc-next aria-label="Next work">→</button>
            <?php endif; ?>
            <button type="button" class="jsc-open" data-jsc-view>View <span aria-hidden="true">→</span></button>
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
