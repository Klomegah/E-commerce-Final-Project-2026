<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The print form: photograph, title, sizes, mediums, and links.
 *
 * Independent thought and direction:
 * - I removed the softcopy field and the show-on-site switch from this form.
 * - The photograph has to save, and it still has to be there the next day. I had uploads on the live site that never showed up.
 * - The save control was sitting on the fields. I sent the cramped form back.
 */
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
$sizes = (new SizeClass())->getAll(true);
$sizeLabels = array_column($sizes, 'label') ?: ['A0', 'A1'];
$mediumOptions = ask_print_mediums();
$defaultMedium = array_key_first($mediumOptions) ?: 'luster';
if (isset($mediumOptions['luster'])) {
    $defaultMedium = 'luster';
}

$variants = $id ? $model->getVariants($id, true) : [];
if (!$variants) {
    $variants = [['variant_id' => 0, 'size_label' => '', 'medium' => $defaultMedium, 'price' => '']];
}

$v = function ($key, $default = '') use ($print) {
    return ask_old($key, $print[$key] ?? $default);
};

$pageTitle = $print ? 'Edit ' . $print['title'] : 'Add print';
$adminActive = 'prints';
require __DIR__ . '/../layout/admin_header.php';
?>
<a href="prints.php" class="muted">← Prints</a>
<h1><?= e($pageTitle) ?></h1>

<form action="<?= BASE_URL ?>actions/admin_save_print_action.php" method="post" novalidate enctype="multipart/form-data" class="admin-cols" data-print-form data-default-medium="<?= e($defaultMedium) ?>">
    <?= ask_csrf_field() ?>
    <input type="hidden" name="print_id" value="<?= $id ?>">

    <section class="card form-stack">
        <label>Title<input name="title" required value="<?= e($v('title')) ?>"></label>
        <?php if ($print): ?><p class="label"><?= e($print['code']) ?></p><?php endif; ?>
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
                    <td class="variant-remove-cell"><button type="button" class="btn btn-danger btn-sm" data-remove-variant aria-label="Remove">Remove</button></td>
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
            <h2>Edition</h2>
            <label class="check"><input type="radio" name="edition_type" value="open" <?= $v('edition_type', 'open') === 'open' ? 'checked' : '' ?>> Open (print as many as sell)</label>
            <label class="check"><input type="radio" name="edition_type" value="limited" <?= $v('edition_type') === 'limited' ? 'checked' : '' ?>> Limited (fixed number, then stops)</label>
            <label>Edition size<input type="number" name="edition_size" min="1" value="<?= e($v('edition_size')) ?>"></label>
            <?php if ($print && $print['edition_type'] === 'limited'): ?><p class="label"><?= (int) $print['editions_sold'] ?> sold</p><?php endif; ?>
        </section>
        <section class="card form-stack">
            <h2>Homepage</h2>
            <label class="check"><input type="checkbox" name="on_homepage" value="1" <?= !empty($v('on_homepage')) ? 'checked' : '' ?>> Show on the homepage</label>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save print</button></div>
        </section>
    </div>
</form>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
