<?php /* Expects $p (a print row with from_price). */ ?>
<a class="print-card" href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($p['slug']) ?>">
    <div class="print-frame"><?= print_visual($p) ?></div>
    <div class="print-meta">
        <span class="print-title"><?= e($p['title']) ?></span>
        <span class="print-price">from <?= money($p['from_price']) ?></span>
    </div>
    <div class="print-sub">
        <span class="label"><?= e($p['code']) ?></span>
        <?php if ($p['edition_type'] === 'limited'): ?>
            <?php $left = (int) $p['edition_size'] - (int) $p['editions_sold']; ?>
            <span class="badge <?= $left <= 0 ? 'badge-dark' : '' ?>">
                <?= $left <= 0 ? 'Sold out' : 'Limited · ' . $left . ' of ' . (int) $p['edition_size'] . ' left' ?>
            </span>
        <?php endif; ?>
    </div>
</a>
