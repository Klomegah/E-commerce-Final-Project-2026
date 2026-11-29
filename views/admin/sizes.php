<?php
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
<p class="muted">Shop sizes for physical prints and softcopy. Default set: A1, A3, A4 — add more anytime.</p>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Label</th><th>Order</th><th>Live</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sizes as $s): ?>
                <tr class="<?= $editing && (int) $editing['size_id'] === (int) $s['size_id'] ? 'row-active' : '' ?>">
                    <td><strong><?= e($s['label']) ?></strong></td>
                    <td><?= (int) $s['sort_order'] ?></td>
                    <td><?= $s['is_active'] ? 'Yes' : 'No' ?></td>
                    <td class="row-actions">
                        <a href="?edit=<?= (int) $s['size_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_size_action.php" method="post"
                              onsubmit="return confirm('Remove size “<?= e($s['label']) ?>”? Existing print rows keep the old label until you edit them.')">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="size_id" value="<?= (int) $s['size_id'] ?>">
                            <button class="link-btn danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['label']) : 'Add size' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_size_action.php" method="post" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="size_id" value="<?= (int) ($editing['size_id'] ?? 0) ?>">
            <label>Label<input name="label" required maxlength="40" placeholder="A1" value="<?= e($editing['label'] ?? '') ?>"></label>
            <label>Order<input type="number" name="sort_order" value="<?= e($editing['sort_order'] ?? '10') ?>"></label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= !isset($editing) || $editing['is_active'] ? 'checked' : '' ?>> Live</label>
            <button class="btn btn-primary btn-sm"><?= $editing ? 'Save' : 'Add size' ?></button>
            <?php if ($editing): ?><a href="sizes.php" class="muted">Cancel</a><?php endif; ?>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
