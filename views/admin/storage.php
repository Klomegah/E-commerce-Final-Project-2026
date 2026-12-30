<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - The Storage tab: used, left, the fill bar, and the warning when the photo database is getting full.
 *
 * Independent thought and direction:
 * - She asked to see how much photograph storage is left without a host account. I wanted that on its own admin tab, not mixed into the order counts.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/StorageClass.php';

require_admin();

$storage = (new StorageClass())->snapshot();
$meterWidth = $storage['used'] > 0 ? max(2, min(100, $storage['percent'])) : 0;
$otherBytes = max(0, $storage['used'] - $storage['photos']);

$pageTitle = 'Storage';
$adminActive = 'storage';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Storage</h1>

<div class="stat-grid">
    <div class="stat<?= $storage['level'] !== 'ok' ? ' stat-alert' : '' ?>">
        <span class="label">Used</span>
        <strong><?= e($storage['used_label']) ?></strong>
        <span class="muted"><?= e($storage['percent_label']) ?> of <?= e($storage['capacity_label']) ?></span>
    </div>
    <div class="stat">
        <span class="label">Left</span>
        <strong><?= e($storage['left_label']) ?></strong>
        <span class="muted">of <?= e($storage['capacity_label']) ?></span>
    </div>
    <div class="stat">
        <span class="label">Photographs</span>
        <strong><?= e($storage['photos_label']) ?></strong>
        <span class="muted"><?= (int) $storage['photo_count'] ?> saved <?= (int) $storage['photo_count'] === 1 ? 'file' : 'files' ?></span>
    </div>
    <div class="stat">
        <span class="label">Everything else</span>
        <strong><?= e(StorageClass::label($otherBytes)) ?></strong>
        <span class="muted">orders, bookings, and the database's own files</span>
    </div>
</div>

<section class="card storage-card<?= $storage['level'] !== 'ok' ? ' storage-' . e($storage['level']) : '' ?>">
    <div class="card-head">
        <h2>Disk</h2>
        <span class="muted"><?= e($storage['percent_label']) ?> used</span>
    </div>
    <div class="hbar-track storage-meter" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) round($storage['percent']) ?>" aria-label="Storage used">
        <i style="width:<?= (float) $meterWidth ?>%"></i>
    </div>
    <p class="hint">This is a close estimate of the database disk that holds the photographs. It can differ a little from the host meter.</p>
    <?php if ($storage['level'] === 'warn'): ?>
        <p class="storage-warning">Storage is getting full. Remove unused photographs before the next upload.</p>
    <?php elseif ($storage['level'] === 'full'): ?>
        <p class="storage-warning">Storage is almost full. New photographs may fail to save.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
