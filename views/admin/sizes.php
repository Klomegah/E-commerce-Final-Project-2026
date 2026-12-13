<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The size list, refactored from the CrownCare category admin.
 *
 * Independent thought and direction:
 * - The CrownCare category list was repurposed and kept, and renamed as print sizes.
 * - I found delete asked for confirmation and then left the size on the page. This screen has to remove the row.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/SizeClass.php';

require_admin();
$model = new SizeClass();
$sizes = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;

$pageTitle = 'Print sizes';
$adminActive = 'sizes';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Print sizes</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Label</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sizes as $s): ?>
                <tr class="<?= $editing && (int) $editing['size_id'] === (int) $s['size_id'] ? 'row-active' : '' ?>">
                    <td><strong><?= e($s['label']) ?></strong></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $s['size_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_size_action.php" method="post" novalidate
                                  data-confirm="Remove size “<?= e($s['label']) ?>”?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="size_id" value="<?= (int) $s['size_id'] ?>">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['label']) : 'Add size' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_size_action.php" method="post" novalidate class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="size_id" value="<?= (int) ($editing['size_id'] ?? 0) ?>">
            <label>Label<input name="label" required maxlength="40" placeholder="A1" value="<?= e(ask_old('label', $editing['label'] ?? '')) ?>"></label>
            <input type="hidden" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? (count($sizes) + 1)) ?>">
            <div class="form-actions">
                <button class="btn btn-primary btn-sm"><?= $editing ? 'Save' : 'Add size' ?></button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="sizes.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
