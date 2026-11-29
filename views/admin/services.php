<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/ServiceClass.php';
require_once __DIR__ . '/../../classes/PrintClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$model = new ServiceClass();
$services = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$s = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};
$prints = (new PrintClass())->getAllForAdmin();
$portfolio = (new SiteClass())->getPortfolio(false);
$behind = (new BehindClass())->getAllForAdmin();

$pageTitle = 'Services';
$adminActive = 'services';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Services</h1>
<div class="admin-cols">
    <section class="card">
        <table class="table">
            <thead><tr><th>Service</th><th>Type</th><th>Price</th><th>Live</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($services as $row): ?>
                <tr class="<?= $row['is_active'] ? '' : 'row-muted' ?>">
                    <td><?= e($row['name']) ?><br><span class="muted"><?= e($row['summary']) ?></span></td>
                    <td><?= $row['price_type'] === 'fixed' ? 'Pay online' : 'Enquiry' ?><?= !empty($row['is_consultation']) ? ' · Consult' : '' ?></td>
                    <td><?= $row['price'] !== null ? money($row['price']) : '-' ?></td>
                    <td><?= $row['is_active'] ? 'Yes' : 'No' ?></td>
                    <td><a href="?edit=<?= (int) $row['service_id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['name']) : 'New service' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_save_service_action.php" method="post" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="service_id" value="<?= (int) ($editing['service_id'] ?? 0) ?>">
            <label>Name<input name="name" required value="<?= e($s('name')) ?>"></label>
            <label>One-line summary<input name="summary" required maxlength="255" value="<?= e($s('summary')) ?>"></label>
            <label>Popup details (~100 words)
                <textarea name="detail_text" rows="4" maxlength="700" data-word-count data-word-max="100"><?= e($s('detail_text', $s('description'))) ?></textarea>
                <span class="hint"><span data-word-count-out>0</span> / 100 words</span>
            </label>
            <label>Description (internal / long)<textarea name="description" rows="2"><?= e($s('description')) ?></textarea></label>
            <label>What's included (one per line)<textarea name="includes" rows="3"><?= e($s('includes')) ?></textarea></label>
            <label class="check"><input type="radio" name="price_type" value="fixed" <?= $s('price_type', 'enquiry') === 'fixed' ? 'checked' : '' ?>> Fixed price</label>
            <label class="check"><input type="radio" name="price_type" value="enquiry" <?= $s('price_type', 'enquiry') === 'enquiry' ? 'checked' : '' ?>> Enquiry</label>
            <div class="form-2">
                <label>Price (GH₵)<input type="number" step="0.01" min="0" name="price" value="<?= e($s('price')) ?>"></label>
                <label>Duration<input name="duration" placeholder="e.g. 1 hour" value="<?= e($s('duration')) ?>"></label>
            </div>
            <label class="check"><input type="checkbox" name="is_consultation" value="1" <?= $s('is_consultation') ? 'checked' : '' ?>> AskPhotos / Creative Consultation (first N minutes free)</label>
            <label>Free minutes<input type="number" name="consult_free_minutes" min="0" value="<?= e($s('consult_free_minutes', 20)) ?>"></label>
            <label>Related link type
                <select name="related_type">
                    <option value="">None</option>
                    <option value="print" <?= $s('related_type') === 'print' ? 'selected' : '' ?>>Print</option>
                    <option value="portfolio" <?= $s('related_type') === 'portfolio' ? 'selected' : '' ?>>Portfolio</option>
                    <option value="behind" <?= $s('related_type') === 'behind' ? 'selected' : '' ?>>Behind The Image</option>
                    <option value="url" <?= $s('related_type') === 'url' ? 'selected' : '' ?>>Custom URL</option>
                </select>
            </label>
            <label>Related item
                <select name="related_id">
                    <option value="0">—</option>
                    <?php foreach ($prints as $p): ?>
                        <option value="<?= (int) $p['print_id'] ?>" <?= (int) $s('related_id') === (int) $p['print_id'] && $s('related_type') === 'print' ? 'selected' : '' ?>><?= e($p['title']) ?> (print)</option>
                    <?php endforeach; ?>
                    <?php foreach ($portfolio as $w): ?>
                        <option value="<?= (int) $w['item_id'] ?>" <?= (int) $s('related_id') === (int) $w['item_id'] && $s('related_type') === 'portfolio' ? 'selected' : '' ?>><?= e($w['title']) ?> (portfolio)</option>
                    <?php endforeach; ?>
                    <?php foreach ($behind as $b): ?>
                        <option value="<?= (int) $b['behind_id'] ?>" <?= (int) $s('related_id') === (int) $b['behind_id'] && $s('related_type') === 'behind' ? 'selected' : '' ?>><?= e($b['title']) ?> (story)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Or custom URL<input type="url" name="related_url" value="<?= e($s('related_url')) ?>"></label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $s('is_active', 1) ? 'checked' : '' ?>> Show on site</label>
            <button class="btn btn-primary btn-sm">Save service</button>
            <?php if ($editing): ?><a href="services.php" class="muted">Cancel</a><?php endif; ?>
        </form>
    </section>
</div>
<script>
(function () {
    var ta = document.querySelector('[data-word-count]');
    var out = document.querySelector('[data-word-count-out]');
    if (!ta || !out) return;
    var max = parseInt(ta.getAttribute('data-word-max') || '100', 10);
    function count() {
        var n = (ta.value.trim().match(/\S+/g) || []).length;
        out.textContent = n;
        out.style.color = n > max ? '#A03322' : '';
    }
    ta.addEventListener('input', count);
    count();
})();
</script>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>