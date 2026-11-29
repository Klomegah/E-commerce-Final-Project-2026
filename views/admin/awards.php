<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/AwardClass.php';
require_once __DIR__ . '/../../classes/PrintClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$model = new AwardClass();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};
$prints = (new PrintClass())->getAllForAdmin();
$portfolio = (new SiteClass())->getPortfolio(false);
$behind = (new BehindClass())->getAllForAdmin();

$pageTitle = 'Awards';
$adminActive = 'awards';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Awards &amp; recognition</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Year</th><th>Title</th><th>Body</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="4" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr class="<?= $r['is_active'] ? '' : 'row-muted' ?>">
                    <td><?= e($r['year_label'] ?: '—') ?></td>
                    <td><strong><?= e($r['title']) ?></strong></td>
                    <td><?= e($r['body']) ?></td>
                    <td class="row-actions"><a href="?edit=<?= (int) $r['award_id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card form-stack">
        <h2><?= $editing ? 'Edit' : 'Add award' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_award_action.php" method="post">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="award_id" value="<?= (int) ($editing['award_id'] ?? 0) ?>">
            <label>Title<input name="title" required maxlength="200" value="<?= e($v('title')) ?>"></label>
            <label>Awarding body<input name="body" required maxlength="200" value="<?= e($v('body')) ?>" placeholder="World Press Photo"></label>
            <label>Year<input name="year_label" maxlength="40" value="<?= e($v('year_label')) ?>" placeholder="2024"></label>
            <label>Link<input type="url" name="url" value="<?= e($v('url')) ?>" placeholder="https://…"></label>
            <label>Related work type
                <select name="related_type">
                    <option value="">None</option>
                    <option value="print" <?= $v('related_type') === 'print' ? 'selected' : '' ?>>Print</option>
                    <option value="portfolio" <?= $v('related_type') === 'portfolio' ? 'selected' : '' ?>>Portfolio</option>
                    <option value="behind" <?= $v('related_type') === 'behind' ? 'selected' : '' ?>>Behind The Image</option>
                </select>
            </label>
            <label>Related item
                <select name="related_id">
                    <option value="0">—</option>
                    <optgroup label="Prints">
                        <?php foreach ($prints as $p): ?>
                            <option value="<?= (int) $p['print_id'] ?>" <?= (int) $v('related_id') === (int) $p['print_id'] && $v('related_type') === 'print' ? 'selected' : '' ?>><?= e($p['title']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Portfolio">
                        <?php foreach ($portfolio as $w): ?>
                            <option value="<?= (int) $w['item_id'] ?>" <?= (int) $v('related_id') === (int) $w['item_id'] && $v('related_type') === 'portfolio' ? 'selected' : '' ?>><?= e($w['title']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Behind The Image">
                        <?php foreach ($behind as $s): ?>
                            <option value="<?= (int) $s['behind_id'] ?>" <?= (int) $v('related_id') === (int) $s['behind_id'] && $v('related_type') === 'behind' ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
            </label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $editing ? ($editing['is_active'] ? 'checked' : '') : 'checked' ?>> Visible</label>
            <button class="btn btn-primary" type="submit">Save</button>
            <?php if ($editing): ?><a class="muted" href="awards.php">Cancel</a><?php endif; ?>
        </form>
        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_award_action.php" method="post" onsubmit="return confirm('Delete this award?')" style="margin-top:16px">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete">
                <input type="hidden" name="award_id" value="<?= (int) $editing['award_id'] ?>">
                <button class="link-btn danger" type="submit">Delete</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
