<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$model = new BehindClass();
$rows = $model->getAllForAdmin();

$pageTitle = 'Behind The Image';
$adminActive = 'behind';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1>Behind The Image</h1>
    <a class="btn btn-primary btn-sm" href="behind_write.php">+ New story</a>
</div>

<div class="card table-scroll">
    <table class="table">
        <thead><tr><th>Title</th><th>Status</th><th>Theme</th><th>Updated</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">No stories yet.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr class="<?= $r['is_published'] ? '' : 'row-muted' ?>">
                <td><?= e($r['title']) ?></td>
                <td><?= $r['is_published'] ? 'Published' : 'Draft' ?></td>
                <td><?= e(BehindClass::THEMES[$r['theme']] ?? $r['theme']) ?></td>
                <td><?= e(ask_admin_datetime($r['updated_at'])) ?></td>
                <td class="row-actions">
                    <a href="behind_write.php?id=<?= (int) $r['behind_id'] ?>">Edit</a>
                    <form action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" onsubmit="return confirm('Delete this story?')">
                        <?= ask_csrf_field() ?>
                        <input type="hidden" name="op" value="delete">
                        <input type="hidden" name="behind_id" value="<?= (int) $r['behind_id'] ?>">
                        <button class="link-btn danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
