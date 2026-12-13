<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - The award form: title and text.
 *
 * Independent thought and direction:
 * - Awards stay separate from credits. I checked that after the two were easy to confuse.
 * - The entries are the studio's real awards. This form is where they are added.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/AwardClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$model = new AwardClass();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};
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
            <thead><tr><th class="col-tight">Year</th><th>Title</th><th>Body</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="4" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="col-tight"><?= e($r['year_label'] ?: '—') ?></td>
                    <td><strong><?= e($r['title']) ?></strong></td>
                    <td><?= e($r['body']) ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $r['award_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_award_action.php" method="post" novalidate data-confirm="Delete this award?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="award_id" value="<?= (int) $r['award_id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card form-stack">
        <h2><?= $editing ? 'Edit' : 'Add award' ?></h2>
        <form class="form-stack" action="<?= BASE_URL ?>actions/admin_award_action.php" method="post" novalidate enctype="multipart/form-data">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="award_id" value="<?= (int) ($editing['award_id'] ?? 0) ?>">
            <label>Title<input name="title" required maxlength="200" value="<?= e($v('title')) ?>"></label>
            <label>Awarding body<input name="body" required maxlength="200" value="<?= e($v('body')) ?>" placeholder="World Press Photo"></label>
            <label>Year<input name="year_label" maxlength="40" value="<?= e($v('year_label')) ?>" placeholder="2024"></label>
            <label>Link<input type="url" name="url" value="<?= e($v('url')) ?>" placeholder="https://…"></label>
            <label>Picture
                <?php if (!empty($editing['image'])): ?>
                    <img src="<?= e(print_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current>
                <?php endif; ?>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>
            <label>Related work
                <select name="related_type" data-award-kind>
                    <option value="">None</option>
                    <option value="portfolio" <?= $v('related_type') === 'portfolio' ? 'selected' : '' ?>>Portfolio</option>
                    <option value="behind" <?= $v('related_type') === 'behind' ? 'selected' : '' ?>>Behind The Image</option>
                </select>
            </label>
            <label>Which piece
                <select name="related_id" data-award-item>
                    <option value="0">—</option>
                    <?php foreach ($portfolio as $w): ?>
                        <option data-kind="portfolio" value="<?= (int) $w['item_id'] ?>" <?= (int) $v('related_id') === (int) $w['item_id'] && $v('related_type') === 'portfolio' ? 'selected' : '' ?>><?= e($w['title']) ?></option>
                    <?php endforeach; ?>
                    <?php foreach ($behind as $s): ?>
                        <option data-kind="behind" value="<?= (int) $s['behind_id'] ?>" <?= (int) $v('related_id') === (int) $s['behind_id'] && $v('related_type') === 'behind' ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-actions">
                <button class="btn btn-primary btn-sm" type="submit">Save</button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="awards.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<script>
(function () {
    var type = document.querySelector('[data-award-kind]');
    var item = document.querySelector('[data-award-item]');
    if (!type || !item) return;
    function sync() {
        var kind = type.value;
        Array.prototype.forEach.call(item.options, function (opt) {
            var rowKind = opt.getAttribute('data-kind');
            opt.hidden = !!rowKind && rowKind !== kind;
        });
        var selected = item.options[item.selectedIndex];
        if (selected && selected.hidden) item.value = '0';
        item.disabled = kind === '';
    }
    type.addEventListener('change', sync);
    sync();
})();
</script>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
