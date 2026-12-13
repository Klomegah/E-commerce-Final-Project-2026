<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The medium list. A print price is size plus medium.
 *
 * Independent thought and direction:
 * - CrownCare priced by size only. I added medium because that is how these prints are sold.
 * - Delete has to remove the medium. That is the same failure I had already hit on sizes.
 */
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
            <thead><tr><th>Name</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['label']) ?></strong></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $r['medium_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_medium_action.php" method="post" novalidate
                                  data-confirm="Remove medium “<?= e($r['label']) ?>”?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="medium_id" value="<?= (int) $r['medium_id'] ?>">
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
        <h2><?= $editing ? 'Edit' : 'Add medium' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_medium_action.php" method="post" novalidate class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="medium_id" value="<?= (int) ($editing['medium_id'] ?? 0) ?>">
            <label>Name<input name="label" required maxlength="120" placeholder="Canvas" value="<?= e(ask_old('label', $editing['label'] ?? '')) ?>"></label>
            <input type="hidden" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? (count($rows) + 1)) ?>">
            <div class="form-actions">
                <button class="btn btn-primary btn-sm"><?= $editing ? 'Save' : 'Add medium' ?></button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="mediums.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
