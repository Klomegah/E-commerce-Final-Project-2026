<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PrintClass.php';
require_once __DIR__ . '/../../classes/SizeClass.php';
require_once __DIR__ . '/../../classes/PrintLinkClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/ExhibitionClass.php';
require_once __DIR__ . '/../../classes/BehindClass.php';
require_once __DIR__ . '/../../classes/MediumClass.php';

require_admin();

$model = new PrintClass();
$id = (int) ($_GET['id'] ?? 0);
$print = $id ? $model->getById($id) : null;
if ($id && !$print) {
    ask_not_found();
}
$collections = $model->getCollections('shop');
$sizes = (new SizeClass())->getAll(true);
$sizeLabels = array_column($sizes, 'label') ?: ['A1', 'A3', 'A4'];
$defaultSize = $sizeLabels[0];
$mediumOptions = ask_print_mediums();

$variants = $id ? $model->getVariants($id, false) : [
    ['variant_id' => 0, 'size_label' => 'A1', 'medium' => 'luster', 'price' => ''],
    ['variant_id' => 0, 'size_label' => 'A3', 'medium' => 'luster', 'price' => ''],
    ['variant_id' => 0, 'size_label' => 'A4', 'medium' => 'softcopy', 'price' => ''],
];
for ($i = 0; $i < 4; $i++) {
    $variants[] = ['variant_id' => 0, 'size_label' => $defaultSize, 'medium' => 'luster', 'price' => ''];
}

$links = $id ? (new PrintLinkClass())->getForPrint($id) : [];
if (!$links) {
    $links = [['link_type' => 'url', 'label' => '', 'url' => '', 'ref_id' => 0]];
}

$allPrints = $model->getAllForAdmin();
$portfolio = (new SiteClass())->getPortfolio(false);
$exhibitions = (new ExhibitionClass())->getAll(false);
$behindStories = (new BehindClass())->getAllForAdmin();

$v = function ($key, $default = '') use ($print) {
    return ask_old($key, $print[$key] ?? $default);
};

$pageTitle = $print ? 'Edit ' . $print['title'] : 'Add print';
$adminActive = 'prints';
require __DIR__ . '/../layout/admin_header.php';
?>
<a href="prints.php" class="muted">← Prints</a>
<h1><?= e($pageTitle) ?></h1>
<p class="muted">Sizes: <a href="sizes.php">Print sizes</a> · Mediums (incl. Softcopy): <a href="mediums.php">Print mediums</a>. Frames are preview-only — not sold.</p>

<form action="<?= BASE_URL ?>actions/admin_save_print_action.php" method="post" enctype="multipart/form-data" class="admin-cols">
    <?= ask_csrf_field() ?>
    <input type="hidden" name="print_id" value="<?= $id ?>">

    <section class="card form-stack">
        <label>Title<input name="title" required value="<?= e($v('title')) ?>"></label>
        <?php if ($print): ?><p class="label"><?= e($print['code']) ?></p><?php endif; ?>
        <div class="form-2">
            <label>Category
                <select name="collection_id">
                    <option value="0">None</option>
                    <?php foreach ($collections as $c): ?>
                        <option value="<?= $c['collection_id'] ?>" <?= (int) $v('collection_id') === (int) $c['collection_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Year<input type="number" name="year_taken" min="1950" max="<?= date('Y') ?>" value="<?= e($v('year_taken')) ?>"></label>
        </div>
        <label>Location<input name="location" value="<?= e($v('location')) ?>"></label>
        <label>Story<textarea name="story" rows="5"><?= e($v('story')) ?></textarea></label>

        <h2>Sizes &amp; prices</h2>
        <table class="table variant-table">
            <thead><tr><th>Size</th><th>Medium</th><th>Price (GH₵)</th></tr></thead>
            <tbody>
            <?php foreach ($variants as $n => $row): ?>
                <tr>
                    <td>
                        <input type="hidden" name="variants[<?= $n ?>][variant_id]" value="<?= (int) $row['variant_id'] ?>">
                        <select name="variants[<?= $n ?>][size_label]">
                            <option value="">—</option>
                            <?php foreach ($sizeLabels as $label): ?>
                                <option value="<?= e($label) ?>" <?= ($row['size_label'] ?? '') === $label ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                            <?php if (!empty($row['size_label']) && !in_array($row['size_label'], $sizeLabels, true)): ?>
                                <option value="<?= e($row['size_label']) ?>" selected><?= e($row['size_label']) ?> (old)</option>
                            <?php endif; ?>
                        </select>
                    </td>
                    <td><select name="variants[<?= $n ?>][medium]">
                        <?php foreach ($mediumOptions as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($row['medium'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></td>
                    <td><input type="number" step="0.01" min="0" name="variants[<?= $n ?>][price]" value="<?= e($row['price']) ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Go deeper</h2>
        <div data-print-link-list>
            <?php foreach ($links as $n => $link): ?>
                <div class="form-stack" data-print-link-row style="margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--line)">
                    <label>Label<input name="links[<?= $n ?>][label]" value="<?= e($link['label'] ?? '') ?>" placeholder="Label"></label>
                    <label>Type
                        <select name="links[<?= $n ?>][link_type]" data-link-type>
                            <?php foreach (PRINT_LINK_TYPES as $key => $label): ?>
                                <option value="<?= $key ?>" <?= ($link['link_type'] ?? 'url') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label data-link-url-wrap>URL<input name="links[<?= $n ?>][url]" value="<?= e($link['url'] ?? '') ?>" placeholder="https://"></label>
                    <label data-link-ref-wrap>Target
                        <select name="links[<?= $n ?>][ref_id]">
                            <option value="0">Choose…</option>
                            <optgroup label="Prints">
                                <?php foreach ($allPrints as $p): ?>
                                    <?php if ((int) $p['print_id'] === $id) continue; ?>
                                    <option value="<?= (int) $p['print_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $p['print_id'] && ($link['link_type'] ?? '') === 'print' ? 'selected' : '' ?>><?= e($p['title']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Portfolio">
                                <?php foreach ($portfolio as $w): ?>
                                    <option value="<?= (int) $w['item_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $w['item_id'] && ($link['link_type'] ?? '') === 'portfolio' ? 'selected' : '' ?>><?= e($w['title']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Exhibitions">
                                <?php foreach ($exhibitions as $ex): ?>
                                    <option value="<?= (int) $ex['exhibition_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $ex['exhibition_id'] && ($link['link_type'] ?? '') === 'exhibition' ? 'selected' : '' ?>><?= e($ex['title']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Behind The Image">
                                <?php foreach ($behindStories as $s): ?>
                                    <option value="<?= (int) $s['behind_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $s['behind_id'] && ($link['link_type'] ?? '') === 'behind' ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </label>
                    <button type="button" class="link-btn danger" data-remove-print-link>Remove</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-add-print-link>+ Add link</button>
    </section>

    <div class="stack">
        <section class="card form-stack">
            <h2>Web image</h2>
            <?php if ($print && $print['image']): ?>
                <img src="<?= e(print_image_url($print['image'])) ?>" alt="" class="hero-preview" data-preview-current>
            <?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview>
        </section>
        <section class="card form-stack">
            <h2>Softcopy file</h2>
            <p class="muted">Required when you sell Softcopy. Buyers download this after payment. Not shown on the public site.</p>
            <?php if ($print && !empty($print['softcopy_file'])): ?>
                <p class="label">Uploaded: <?= e($print['softcopy_original'] ?: $print['softcopy_file']) ?></p>
            <?php else: ?>
                <p class="hint">No softcopy file yet.</p>
            <?php endif; ?>
            <input type="file" name="softcopy_file" accept=".jpg,.jpeg,.png,.webp,.tif,.tiff,.zip,image/jpeg,image/png,image/webp,image/tiff,application/zip">
        </section>
        <section class="card form-stack">
            <h2>Edition</h2>
            <label class="check"><input type="radio" name="edition_type" value="open" <?= $v('edition_type', 'open') === 'open' ? 'checked' : '' ?>> Open (print as many as sell)</label>
            <label class="check"><input type="radio" name="edition_type" value="limited" <?= $v('edition_type') === 'limited' ? 'checked' : '' ?>> Limited (fixed number, then stops)</label>
            <label>Edition size<input type="number" name="edition_size" min="1" value="<?= e($v('edition_size')) ?>"></label>
            <?php if ($print && $print['edition_type'] === 'limited'): ?><p class="label"><?= (int) $print['editions_sold'] ?> sold</p><?php endif; ?>
        </section>
        <section class="card form-stack">
            <h2>Visibility</h2>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $v('is_active', 1) ? 'checked' : '' ?>> Live</label>
            <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $v('is_featured') ? 'checked' : '' ?>> Featured</label>
            <button class="btn btn-primary">Save print</button>
        </section>
    </div>
</form>
<script>
(function () {
    var list = document.querySelector('[data-print-link-list]');
    var addBtn = document.querySelector('[data-add-print-link]');
    if (!list || !addBtn) return;
    function reindex() {
        Array.prototype.forEach.call(list.querySelectorAll('[data-print-link-row]'), function (row, i) {
            row.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(/links\[\d+]/, 'links[' + i + ']');
            });
        });
    }
    function bindRow(row) {
        var type = row.querySelector('[data-link-type]');
        var urlWrap = row.querySelector('[data-link-url-wrap]');
        var refWrap = row.querySelector('[data-link-ref-wrap]');
        var sync = function () {
            var isUrl = !type || type.value === 'url';
            if (urlWrap) urlWrap.hidden = !isUrl;
            if (refWrap) refWrap.hidden = isUrl;
        };
        if (type) type.addEventListener('change', sync);
        sync();
        var rm = row.querySelector('[data-remove-print-link]');
        if (rm) {
            rm.addEventListener('click', function () {
                if (list.querySelectorAll('[data-print-link-row]').length <= 1) {
                    row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                    if (type) type.value = 'url';
                    var ref = row.querySelector('select[name*="[ref_id]"]');
                    if (ref) ref.value = '0';
                    sync();
                    return;
                }
                row.remove();
                reindex();
            });
        }
    }
    list.querySelectorAll('[data-print-link-row]').forEach(bindRow);
    addBtn.addEventListener('click', function () {
        var first = list.querySelector('[data-print-link-row]');
        if (!first) return;
        var clone = first.cloneNode(true);
        clone.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        var sels = clone.querySelectorAll('select');
        if (sels[0]) sels[0].value = 'url';
        if (sels[1]) sels[1].value = '0';
        list.appendChild(clone);
        reindex();
        bindRow(clone);
    });
})();
</script>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
