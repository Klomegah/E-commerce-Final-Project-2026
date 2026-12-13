<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - The awards list, separate from the credits page.
 *
 * Independent thought and direction:
 * - Awards are their own page. I checked that after credits and awards were easy to confuse.
 * - The entries are the studio's awards, added in admin. This page is the public list.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/AwardClass.php';

$model = new AwardClass();
$rows = $model->getAll(true);

$pageTitle = 'Awards';
$navActive = 'awards';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Awards', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap behind-tabs-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Awards</h1>
</section>

<section class="wrap exhibitions-page">
    <?php if (!$rows): ?>
        <p class="muted">Coming soon.</p>
    <?php else: ?>
        <ul class="exhibit-list">
            <?php foreach ($rows as $r): ?>
                <?php $relatedHref = $model->resolveRelatedHref($r['related_type'] ?? '', $r['related_id'] ?? 0); ?>
                <li class="exhibit-row" id="award-<?= (int) $r['award_id'] ?>">
                    <span class="exhibit-year"><?= e($r['year_label'] ?: '') ?></span>
                    <div class="exhibit-body">
                        <?php if ($r['url']): ?>
                            <a class="exhibit-title" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                        <?php elseif ($relatedHref): ?>
                            <a class="exhibit-title" href="<?= e($relatedHref) ?>"><?= e($r['title']) ?></a>
                        <?php else: ?>
                            <span class="exhibit-title"><?= e($r['title']) ?></span>
                        <?php endif; ?>
                        <p class="exhibit-meta"><?= e($r['body']) ?></p>
                    </div>
                    <?php if (!empty($r['image'])): ?>
                        <div class="exhibit-thumb">
                            <img src="<?= e(print_image_url($r['image'])) ?>" alt="">
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
