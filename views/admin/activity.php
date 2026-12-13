<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - The admin log: who saved what, with filters.
 *
 * Independent thought and direction:
 * - I wanted a record of admin saves after so many live fixes, so a change could be traced without opening the database.
 * - Customer browsing is not listed here. This page is admin activity.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/ActivityClass.php';

require_admin();
$model = new ActivityClass();
$who = (int) ($_GET['who'] ?? 0);
$area = (string) ($_GET['area'] ?? '');
$rows = $model->search($who, $area);

$pageTitle = 'Activity log';
$adminActive = 'activity';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Activity log</h1>
<form class="filter-bar" method="get">
    <select name="who" onchange="this.form.submit()">
        <option value="0">Everyone</option>
        <?php foreach ($model->people() as $p): ?>
            <option value="<?= (int) $p['user_id'] ?>" <?= $who === (int) $p['user_id'] ? 'selected' : '' ?>><?= e($p['user_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="area" onchange="this.form.submit()">
        <option value="">All areas</option>
        <?php foreach ($model->areas() as $a): ?>
            <option <?= $area === $a ? 'selected' : '' ?>><?= e($a) ?></option>
        <?php endforeach; ?>
    </select>
</form>
<section class="card table-scroll">
    <?php if (!$rows): ?>
        <p class="muted">Nothing yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>When</th><th>Who</th><th>Area</th><th>What happened</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="nowrap" title="UTC <?= e($r['created_at']) ?>"><?= ask_admin_datetime($r['created_at'], ASK_ADMIN_TZ) ?></td>
                    <td><?= e($r['user_name'] ?: 'System') ?></td>
                    <td><span class="status"><?= e($r['area']) ?></span></td>
                    <td><?= e($r['action']) ?><?php if ($r['subject']): ?> <span class="muted">· <?= e($r['subject']) ?></span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
