<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The print list, with trash and restore.
 *
 * Independent thought and direction:
 * - I removed "show on the portfolio." Uploading a print puts it on the site. I had to say that more than once.
 * - Delete has to change the list. I had already watched a confirm button do nothing on sizes.
 * - Restore stays, so the first click does not destroy the print. The control says Delete.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/PrintClass.php';

require_admin();
$trashed = !empty($_GET['trashed']);
$model = new PrintClass();
$prints = $model->getAllForAdmin($trashed);

$pageTitle = $trashed ? 'Deleted prints' : 'Prints';
$adminActive = 'prints';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1><?= $trashed ? 'Deleted prints' : 'Prints' ?></h1>
    <div class="row-actions">
        <?php if ($trashed): ?>
            <a class="btn btn-outline btn-sm" href="prints.php">← Back to prints</a>
        <?php else: ?>
            <a class="bin-link" href="prints.php?trashed=1" aria-label="Deleted prints" title="Deleted prints">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                    <path d="M4 7h16M9 7V4.5h6V7M7.5 7l.8 13h7.4l.8-13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                </svg>
            </a>
            <a class="btn btn-primary btn-sm" href="print_form.php">+ Add print</a>
        <?php endif; ?>
    </div>
</div>
<div class="card table-scroll">
    <table class="table">
        <thead>
            <tr>
                <th></th><th class="col-tight">Code</th><th>Title</th><th>Edition</th>
                <th class="col-tight">Price</th><th class="col-tight">Home</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$prints): ?>
            <tr><td colspan="7" class="muted"><?= $trashed ? 'Nothing deleted.' : 'No prints yet.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($prints as $p): ?>
            <tr>
                <td class="thumb-cell"><?= print_visual($p) ?></td>
                <td class="col-tight"><?= e($p['code']) ?></td>
                <td><?= e($p['title']) ?></td>
                <td class="col-tight"><?= $p['edition_type'] === 'limited' ? (int) $p['editions_sold'] . ' / ' . (int) $p['edition_size'] . ' sold' : 'Open' ?></td>
                <td class="col-tight"><?= $p['from_price'] ? money($p['from_price']) : '-' ?></td>
                <td class="col-tight"><?= !empty($p['on_homepage']) ? 'Yes' : '<span class="muted">—</span>' ?></td>
                <td class="row-actions">
                    <div class="act-pair">
                    <?php if ($trashed): ?>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" novalidate>
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="restore">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <input type="hidden" name="trashed" value="1">
                            <button class="btn btn-outline btn-sm" type="submit">Restore</button>
                        </form>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" novalidate data-confirm="Permanently delete this print? This cannot be undone.">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="purge">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <input type="hidden" name="trashed" value="1">
                            <button class="btn btn-danger btn-sm" type="submit">Purge</button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-edit btn-sm" href="print_form.php?id=<?= (int) $p['print_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_print_action.php" method="post" novalidate data-confirm="Delete this print from the shop? You can restore it from the bin.">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="trash">
                            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
