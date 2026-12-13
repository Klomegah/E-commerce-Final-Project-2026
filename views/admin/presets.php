<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The preset form: the file, the price, and the description.
 *
 * Independent thought and direction:
 * - Presets stay a shop product. I removed softcopy prints and kept this as the downloadable file.
 * - The file for a paid sale still has to be there after a reload. I asked for that when files had gone missing on the live site.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PresetClass.php';

require_admin();
$model = new PresetClass();
$presets = $model->getAll();
$sales = $model->recentSales(20);
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Presets';
$adminActive = 'presets';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Presets &amp; recipes</h1>
<div class="admin-cols">
    <div class="stack">
        <section class="card table-scroll">
            <table class="table">
                <thead><tr><th>Code</th><th>Title</th><th>Price</th><th>Sold</th><th>File</th><th></th></tr></thead>
                <tbody>
                <?php if (!$presets): ?><tr><td colspan="6" class="muted">None yet.</td></tr><?php endif; ?>
                <?php foreach ($presets as $p): ?>
                    <tr class="<?= $editing && $editing['preset_id'] == $p['preset_id'] ? 'row-active' : '' ?>">
                        <td class="mono"><?= e($p['code']) ?></td>
                        <td><strong><?= e($p['title']) ?></strong></td>
                        <td><?= money($p['price']) ?></td>
                        <td><?= (int) $p['sold'] ?></td>
                        <td><?= $p['file_name'] ? '✓' : '<span class="status s-on_hold">Missing</span>' ?></td>
                        <td class="row-actions">
                            <div class="act-pair">
                                <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $p['preset_id'] ?>">Edit</a>
                                <form action="<?= BASE_URL ?>actions/admin_preset_action.php" method="post" novalidate data-confirm="Delete this preset?">
                                    <?= ask_csrf_field() ?>
                                    <input type="hidden" name="op" value="delete">
                                    <input type="hidden" name="preset_id" value="<?= (int) $p['preset_id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <section class="card table-scroll">
            <h2>Recent sales</h2>
            <?php if (!$sales): ?>
                <p class="muted">No sales yet.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Date</th><th>Preset</th><th>Buyer</th><th>Paid</th><th>Downloads</th></tr></thead>
                    <tbody>
                    <?php foreach ($sales as $s): ?>
                        <tr>
                            <td><?= ask_datetime($s['paid_at']) ?></td>
                            <td><?= e($s['preset_title']) ?></td>
                            <td><?= e($s['customer_name']) ?><br><span class="muted"><?= e($s['customer_email']) ?></span></td>
                            <td><?= money_fmt($s['amount'], $s['currency'] ?? ASK_BASE_CURRENCY) ?></td>
                            <td><?= (int) $s['download_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </div>

    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['code']) : 'New preset' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_preset_action.php" method="post" novalidate enctype="multipart/form-data" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="preset_id" value="<?= (int) ($editing['preset_id'] ?? 0) ?>">
            <label>Title<input name="title" required maxlength="150" placeholder="e.g. Harmattan Warm pack" value="<?= e($v('title')) ?>"></label>
            <div class="form-2">
                <label>Price (GH₵)<input type="number" name="price" min="1" step="0.01" required value="<?= e($v('price')) ?>"></label>
                <label>Works with<input name="works_with" maxlength="150" placeholder="Lightroom desktop & mobile" value="<?= e($v('works_with')) ?>"></label>
            </div>
            <label>Short line<input name="summary" maxlength="255" placeholder="Warm, soft tones for golden-hour portraits" value="<?= e($v('summary')) ?>"></label>
            <label>Description<textarea name="description" rows="4" placeholder="What's inside, how to install, what kind of light it suits"><?= e($v('description')) ?></textarea></label>
            <fieldset class="ask-fieldset">
                <legend>Image orientation</legend>
                <?php foreach (['auto' => 'Match image (Auto)', 'portrait' => 'Portrait', 'landscape' => 'Landscape', 'square' => 'Square'] as $orientation => $label): ?>
                    <label class="ask-radio">
                        <input type="radio" name="orientation" value="<?= e($orientation) ?>" data-preset-orientation <?= $v('orientation', $editing['orientation'] ?? 'auto') === $orientation ? 'checked' : '' ?>>
                        <?= e($label) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <div class="form-2">
                <label>Before
                    <?php if ($editing && $editing['image']): ?><img src="<?= e(print_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current><?php endif; ?>
                    <img class="hero-preview" data-file-preview hidden alt="">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview>
                </label>
                <label>Cover / after
                    <?php if ($editing && !empty($editing['after_image'])): ?><img src="<?= e(print_image_url($editing['after_image'])) ?>" alt="" class="hero-preview" data-preview-current><?php endif; ?>
                    <img class="hero-preview" data-file-preview hidden alt="">
                    <input type="file" name="after_image" accept="image/jpeg,image/png,image/webp" data-preview>
                </label>
            </div>
            <label>Preset file (.zip, .xmp, .dng, .cube, .pdf)
                <input type="file" name="preset_file" accept=".<?= implode(',.', PRESET_FILE_TYPES) ?>">
                <?php if ($editing && $editing['file_name']): ?><span class="label"><?= e($editing['file_original']) ?></span><?php endif; ?>
            </label>
            <div class="form-actions">
                <button class="btn btn-primary btn-sm"><?= $editing ? 'Save changes' : 'Add preset' ?></button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="presets.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
