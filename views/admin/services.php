<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/ServiceClass.php';

require_admin();
$model = new ServiceClass();
$services = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$s = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};
$pageTitle = 'Services';
$adminActive = 'services';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Services</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Service</th><th>Type</th><th>Price</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($services as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?><br><span class="muted"><?= e($row['summary']) ?></span></td>
                    <td><?= $row['price_type'] === 'fixed' ? 'Pay online' : 'Enquiry' ?><?= !empty($row['is_consultation']) ? ' · Consult' : '' ?></td>
                    <td><?= $row['price'] !== null ? money($row['price']) : '-' ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $row['service_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_save_service_action.php" method="post" data-confirm="Delete this service?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="service_id" value="<?= (int) $row['service_id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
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
            <div class="form-actions">
                <button class="btn btn-primary btn-sm">Save service</button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="services.php">Cancel</a><?php endif; ?>
            </div>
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