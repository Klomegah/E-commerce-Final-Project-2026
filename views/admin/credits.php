<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/CreditClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';

require_admin();
$model = new CreditClass();
$settings = (new SiteClass())->getSettings();
$model->seedFromSettings($settings);

$credits = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Credits';
$adminActive = 'credits';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Credits</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead>
                <tr><th></th><th>Name</th><th>Type</th><th>Ticker</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$credits): ?>
                <tr><td colspan="5" class="muted">None yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($credits as $c): ?>
                <tr class="<?= $c['is_active'] ? '' : 'row-muted' ?> <?= $editing && (int) $editing['credit_id'] === (int) $c['credit_id'] ? 'row-active' : '' ?>">
                    <td>
                        <?php $src = credit_image_url($c['image']); ?>
                        <?php if ($src): ?>
                            <img src="<?= e($src) ?>" alt="" style="height:28px;max-width:72px;object-fit:contain">
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($c['name']) ?></strong><?= $c['is_active'] ? '' : ' <span class="muted">(hidden)</span>' ?></td>
                    <td><?= $c['kind'] === 'press' ? 'Featured in' : 'Worked with' ?></td>
                    <td><?= $c['show_marquee'] ? 'Yes' : 'No' ?></td>
                    <td class="row-actions">
                        <a href="?edit=<?= (int) $c['credit_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_credit_action.php" method="post" onsubmit="return confirm('Delete this credit?')">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="credit_id" value="<?= (int) $c['credit_id'] ?>">
                            <button class="link-btn danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="card form-stack">
        <h2><?= $editing ? 'Edit credit' : 'Add credit' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_credit_action.php" method="post" enctype="multipart/form-data">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="credit_id" value="<?= (int) ($editing['credit_id'] ?? 0) ?>">

            <label>Name<input name="name" required maxlength="150" value="<?= e($v('name')) ?>"></label>
            <label>Link<input type="url" name="url" value="<?= e($v('url')) ?>" placeholder="https://…"></label>
            <label>Type
                <select name="kind">
                    <option value="press" <?= $v('kind', 'client') === 'press' ? 'selected' : '' ?>>Featured in</option>
                    <option value="client" <?= $v('kind', 'client') === 'client' ? 'selected' : '' ?>>Worked with</option>
                </select>
            </label>
            <label>Order<input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>

            <?php if ($editing && $editing['image']): ?>
                <img src="<?= e(credit_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current>
                <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove logo</label>
            <?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <label>Logo<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview></label>

            <label class="check"><input type="checkbox" name="show_marquee" value="1" <?= $editing ? ($editing['show_marquee'] ? 'checked' : '') : 'checked' ?>> Show in ticker</label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $editing ? ($editing['is_active'] ? 'checked' : '') : 'checked' ?>> Visible</label>

            <button class="btn btn-primary" type="submit">Save</button>
            <?php if ($editing): ?>
                <a class="muted" href="credits.php">Cancel</a>
            <?php endif; ?>
        </form>

        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_credit_action.php" method="post" onsubmit="return confirm('Delete this credit?')" style="margin-top:16px">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete">
                <input type="hidden" name="credit_id" value="<?= (int) $editing['credit_id'] ?>">
                <button class="link-btn danger" type="submit">Delete</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
