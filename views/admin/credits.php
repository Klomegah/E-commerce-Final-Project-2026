<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - One credit: the client, the work, and the link.
 *
 * Independent thought and direction:
 * - Credits are not awards. I asked that after the two screens looked the same.
 * - One organisation can have several jobs. The link opens the work. I removed portfolio, shop, and exhibition as the only link types.
 */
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
                <tr><th>Logo</th><th>Name</th><th>Featured in</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$credits): ?>
                <tr><td colspan="4" class="muted">None yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($credits as $c): ?>
                <tr class="<?= $editing && (int) $editing['credit_id'] === (int) $c['credit_id'] ? 'row-active' : '' ?>">
                    <td>
                        <?php $src = credit_image_url($c['image']); ?>
                        <?php if ($src): ?>
                            <img src="<?= e($src) ?>" alt="" style="height:36px;max-width:96px;object-fit:contain">
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($c['name']) ?></strong></td>
                    <td><?= $c['kind'] === 'press' ? 'Featured in' : 'Worked with' ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $c['credit_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_credit_action.php" method="post" novalidate data-confirm="Delete this credit?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="credit_id" value="<?= (int) $c['credit_id'] ?>">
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
        <h2><?= $editing ? 'Edit credit' : 'Add credit' ?></h2>
        <form class="form-stack" action="<?= BASE_URL ?>actions/admin_credit_action.php" method="post" novalidate enctype="multipart/form-data">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="credit_id" value="<?= (int) ($editing['credit_id'] ?? 0) ?>">

            <label>Name<input name="name" required maxlength="150" value="<?= e($v('name')) ?>"></label>
            <label>Link<input type="url" name="url" value="<?= e($v('url')) ?>" placeholder="https://…"></label>
            <label>Shown as
                <select name="kind">
                    <option value="press" <?= $v('kind', 'client') === 'press' ? 'selected' : '' ?>>Featured in</option>
                    <option value="client" <?= $v('kind', 'client') === 'client' ? 'selected' : '' ?>>Worked with</option>
                </select>
            </label>

            <div class="logo-field">
                <?php if ($editing && $editing['image']): ?>
                    <img src="<?= e(credit_image_url($editing['image'])) ?>" alt="" class="logo-preview" data-preview-current>
                <?php endif; ?>
                <img class="logo-preview" data-file-preview hidden alt="">
                <label>Logo<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview></label>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary btn-sm" type="submit">Save</button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="credits.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
