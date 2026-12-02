<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/MediumClass.php';

require_admin();
$model = new MediumClass();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;

$pageTitle = 'Print mediums';
$adminActive = 'mediums';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Print mediums</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Name</th><th>Live</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="<?= $r['is_active'] ? '' : 'row-muted' ?>">
                    <td><strong><?= e($r['label']) ?></strong></td>
                    <td><?= $r['is_active'] ? 'Yes' : 'No' ?></td>
                    <td class="row-actions">
                        <a href="?edit=<?= (int) $r['medium_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_medium_action.php" method="post"
                              data-confirm="Remove medium “<?= e($r['label']) ?>”?">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="medium_id" value="<?= (int) $r['medium_id'] ?>">
                            <button class="link-btn danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit' : 'Add medium' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_medium_action.php" method="post" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="medium_id" value="<?= (int) ($editing['medium_id'] ?? 0) ?>">
            <label>Name<input name="label" required maxlength="120" placeholder="Canvas" value="<?= e($editing['label'] ?? '') ?>"></label>
            <input type="hidden" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? (count($rows) + 1)) ?>">
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= !isset($editing) || $editing['is_active'] ? 'checked' : '' ?>> Live</label>
            <button class="btn btn-primary btn-sm"><?= $editing ? 'Save' : 'Add medium' ?></button>
            <?php if ($editing): ?><a href="mediums.php" class="muted">Cancel</a><?php endif; ?>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
