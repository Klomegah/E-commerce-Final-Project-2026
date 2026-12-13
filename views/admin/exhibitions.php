<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - The exhibition form.
 *
 * Independent thought and direction:
 * - Exhibitions are their own record, not a flag on a portfolio photograph.
 * - I directed the public page. This form is what fills it.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/ExhibitionClass.php';

require_admin();
$model = new ExhibitionClass();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Exhibitions';
$adminActive = 'exhibitions';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Exhibitions</h1>

<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th class="col-tight">Year</th><th>Title</th><th>Venue</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="4" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="col-tight mono"><?= e($r['year_label'] ?: '—') ?></td>
                    <td><strong><?= e($r['title']) ?></strong></td>
                    <td><?= e(trim(($r['venue'] ?? '') . ($r['location'] ? ', ' . $r['location'] : ''), ', ')) ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $r['exhibition_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_exhibition_action.php" method="post" novalidate data-confirm="Delete this exhibition?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="exhibition_id" value="<?= (int) $r['exhibition_id'] ?>">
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
        <h2><?= $editing ? 'Edit' : 'Add exhibition' ?></h2>
        <form class="form-stack" action="<?= BASE_URL ?>actions/admin_exhibition_action.php" method="post" novalidate enctype="multipart/form-data">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="exhibition_id" value="<?= (int) ($editing['exhibition_id'] ?? 0) ?>">
            <label>Title<input name="title" required maxlength="200" value="<?= e($v('title')) ?>"></label>
            <label>Venue<input name="venue" maxlength="200" value="<?= e($v('venue')) ?>" placeholder="Gallery 1957"></label>
            <label>Location<input name="location" maxlength="150" value="<?= e($v('location')) ?>" placeholder="Accra"></label>
            <label>Year / dates<input name="year_label" maxlength="40" value="<?= e($v('year_label')) ?>" placeholder="2024 — 2025"></label>
            <label>Link<input type="url" name="url" value="<?= e($v('url')) ?>" placeholder="https://…"></label>
            <label>Note<textarea name="note" rows="3"><?= e($v('note')) ?></textarea></label>
            <?php if ($editing && $editing['image']): ?>
                <img src="<?= e(print_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current>
                <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
            <?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <label>Image<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview></label>
            <div class="form-actions">
                <button class="btn btn-primary btn-sm" type="submit">Save</button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="exhibitions.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
