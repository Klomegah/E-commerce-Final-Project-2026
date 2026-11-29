<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PrintClass.php';
require_once __DIR__ . '/../../classes/SizeClass.php';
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
$mediumOptions = ask_print_mediums();
$defaultMedium = array_key_first($mediumOptions) ?: 'luster';
if (isset($mediumOptions['luster'])) {
    $defaultMedium = 'luster';
}

$variants = $id ? $model->getVariants($id, true) : [];
if (!$variants) {
    $variants = [['variant_id' => 0, 'size_label' => '', 'medium' => $defaultMedium, 'price' => '']];
}

$hasSoftcopyFile = $print && !empty($print['softcopy_file']);

$v = function ($key, $default = '') use ($print) {
    return ask_old($key, $print[$key] ?? $default);
};

$pageTitle = $print ? 'Edit ' . $print['title'] : 'Add print';
$adminActive = 'prints';
require __DIR__ . '/../layout/admin_header.php';
?>
<a href="prints.php" class="muted">← Prints</a>
<h1><?= e($pageTitle) ?></h1>

<form action="<?= BASE_URL ?>actions/admin_save_print_action.php" method="post" enctype="multipart/form-data" class="admin-cols" data-print-form data-has-softcopy="<?= $hasSoftcopyFile ? '1' : '0' ?>" data-default-medium="<?= e($defaultMedium) ?>">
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
            <thead><tr><th>Size</th><th>Medium</th><th>Price (GH₵)</th><th></th></tr></thead>
            <tbody data-variant-list>
            <?php foreach ($variants as $n => $row): ?>
                <tr data-variant-row>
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
                    <td>
                        <select name="variants[<?= $n ?>][medium]" data-variant-medium>
                            <?php foreach ($mediumOptions as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= ($row['medium'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" step="0.01" min="0" name="variants[<?= $n ?>][price]" value="<?= e($row['price']) ?>"></td>
                    <td class="variant-remove-cell"><button type="button" class="link-btn danger" data-remove-variant aria-label="Remove">Remove</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-outline btn-sm" data-add-variant>+ Add</button>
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
            <h2>Softcopy file<span class="req" data-softcopy-req hidden> *</span></h2>
            <?php if ($hasSoftcopyFile): ?>
                <p class="label"><?= e($print['softcopy_original'] ?: $print['softcopy_file']) ?></p>
            <?php endif; ?>
            <input type="file" name="softcopy_file" data-softcopy-input accept=".jpg,.jpeg,.png,.webp,.tif,.tiff,.zip,image/jpeg,image/png,image/webp,image/tiff,application/zip">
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
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $v('is_active', 1) ? 'checked' : '' ?>> Live in shop</label>
            <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $v('is_featured') ? 'checked' : '' ?>> Featured in gallery wall</label>
            <button class="btn btn-primary">Save print</button>
        </section>
    </div>
</form>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
