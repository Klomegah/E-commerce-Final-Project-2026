<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PrintClass.php';

require_admin();
$model = new PrintClass();
$categories = $model->getCollections('shop');
$editing = null;
foreach ($model->getCollections('all') as $c) {
    if ((int) $c['collection_id'] === (int) ($_GET['edit'] ?? 0)) {
        $editing = $c;
    }
}

$pageTitle = 'Shop categories';
$adminActive = 'shop_categories';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Shop categories</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Name</th><th>Prints</th><th></th></tr></thead>
            <tbody>
            <?php if (!$categories): ?><tr><td colspan="3" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($categories as $c): ?>
                <tr class="<?= $editing && (int) $editing['collection_id'] === (int) $c['collection_id'] ? 'row-active' : '' ?>">
                    <td><strong><?= e($c['name']) ?></strong></td>
                    <td><?= (int) $c['print_count'] ?></td>
                    <td class="row-actions">
                        <a href="?edit=<?= (int) $c['collection_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_collection_action.php" method="post"
                              onsubmit="return confirm('Delete “<?= e($c['name']) ?>”?')">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="scope" value="shop">
                            <input type="hidden" name="collection_id" value="<?= (int) $c['collection_id'] ?>">
                            <button class="link-btn danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit' : 'New category' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_collection_action.php" method="post" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="scope" value="shop">
            <input type="hidden" name="collection_id" value="<?= (int) ($editing['collection_id'] ?? 0) ?>">
            <label>Name<input name="name" required value="<?= e($editing['name'] ?? '') ?>"></label>
            <label>Description<textarea name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea></label>
            <label class="check"><input type="checkbox" name="for_shop" value="1" <?= !$editing || !empty($editing['for_shop']) ? 'checked' : '' ?>> Shop</label>
            <label class="check"><input type="checkbox" name="for_portfolio" value="1" <?= $editing && !empty($editing['for_portfolio']) ? 'checked' : '' ?>> Also in portfolio</label>
            <button class="btn btn-primary btn-sm"><?= $editing ? 'Save' : 'Add' ?></button>
            <?php if ($editing): ?><a href="shop_categories.php" class="muted">Cancel</a><?php endif; ?>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
