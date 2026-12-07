<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/NowClass.php';

require_admin();
$model = new NowClass();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Narrating Our Waka (NOW)';
$adminActive = 'now';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Narrating Our Waka (NOW)</h1>
<p class="muted">This page is only for YouTube films. Paste a YouTube link and it plays on the public page.</p>

<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th>Name</th><th>Description</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="3" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r):
                $href = now_film_href($r['youtube_url']);
            ?>
                <tr class="<?= $r['is_active'] ? '' : 'row-muted' ?>">
                    <td>
                        <?php if ($href): ?>
                            <a href="<?= e($href) ?>" target="_blank" rel="noopener"><strong><?= e($r['title']) ?></strong></a>
                        <?php else: ?>
                            <strong><?= e($r['title']) ?></strong>
                            <span class="hint">Not a YouTube link. It stays off the public page until you replace it.</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($r['description']) ?></td>
                    <td class="row-actions"><a href="?edit=<?= (int) $r['film_id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card form-stack">
        <h2><?= $editing ? 'Edit film' : 'Add film' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="film_id" value="<?= (int) ($editing['film_id'] ?? 0) ?>">
            <label>Name<input name="title" required maxlength="160" value="<?= e($v('title')) ?>"></label>
            <label>Short description<textarea name="description" rows="4"><?= e($v('description')) ?></textarea></label>
            <label>YouTube link<input type="url" name="youtube_url" required value="<?= e(ask_old('link_url', $v('youtube_url'))) ?>" placeholder="https://www.youtube.com/watch?v=…"></label>
            <label>Order<input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= ($editing && empty($editing['is_active'])) ? '' : 'checked' ?>> Show on the site</label>
            <button class="btn btn-primary" type="submit">Save</button>
            <?php if ($editing): ?><a class="muted" href="now.php">Cancel</a><?php endif; ?>
        </form>
        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" data-confirm="Remove this film from Narrating Our Waka?" style="margin-top:16px">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete">
                <input type="hidden" name="film_id" value="<?= (int) $editing['film_id'] ?>">
                <button class="link-btn danger" type="submit">Delete</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
