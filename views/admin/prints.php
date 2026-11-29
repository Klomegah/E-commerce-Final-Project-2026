<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PrintClass.php';

require_admin();
$trashed = !empty($_GET['trashed']);
$model = new PrintClass();
$prints = $model->getAllForAdmin($trashed);

$pageTitle = $trashed ? 'Trash' : 'Prints';
$adminActive = 'prints';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1><?= $trashed ? 'Trash' : 'Prints' ?></h1>
    <div class="row-actions">
        <?php if ($trashed): ?>
            <a class="btn btn-outline btn-sm" href="prints.php">← Back to prints</a>
        <?php else: ?>
            <a class="muted" href="prints.php?trashed=1">Trash</a>
            <a class="btn btn-primary btn-sm" href="print_form.php">+ Add print</a>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th></th><th>Code</th><th>Title</th><th>Collection</th><th>Edition</th>
                <th>Softcopy</th><th>From</th><th>Status</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$prints): ?>
            <tr><td colspan="9" class="muted"><?= $trashed ? 'Trash is empty.' : 'No prints yet.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($prints as $p): ?>
            <tr class="<?= $p['is_active'] || $trashed ? '' : 'row-muted' ?>">
                <td class="thumb-cell"><?= print_visual($p) ?></td>
                <td><?= e($p['code']) ?></td>
                <td><?= e($p['title']) ?><?= $p['is_featured'] ? ' <span class="badge">Featured</span>' : '' ?></td>
                <td><?= e($p['collection_name'] ?: '-') ?></td>
                <td><?= $p['edition_type'] === 'limited' ? (int) $p['editions_sold'] . ' / ' . (int) $p['edition_size'] . ' sold' : 'Open' ?></td>
                <td><?= !empty($p['softcopy_file']) ? '✓' : '<span class="muted">—</span>' ?></td>
                <td><?= $p['from_price'] ? money($p['from_price']) : '-' ?></td>
                <td><?= $trashed ? 'In trash' : ($p['is_active'] ? 'Live' : 'Archived') ?></td>
                <td class="row-actions">
                    <?php if ($trashed): ?>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" style="display:inline">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="restore">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <input type="hidden" name="trashed" value="1">
                            <button class="link-btn" type="submit">Restore</button>
                        </form>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" style="display:inline" onsubmit="return confirm('Permanently delete this print? Paid softcopy downloads will keep working.');">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="purge">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <input type="hidden" name="trashed" value="1">
                            <button class="link-btn danger" type="submit">Delete forever</button>
                        </form>
                    <?php else: ?>
                        <a href="print_form.php?id=<?= (int) $p['print_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" style="display:inline" onsubmit="return confirm('Move this print to trash? Shop listing disappears; paid downloads stay.');">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="trash">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <button class="link-btn danger" type="submit">Trash</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
