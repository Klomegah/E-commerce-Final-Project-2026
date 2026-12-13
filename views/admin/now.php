<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The film form: a name, a short line, a video link, and the order.
 *
 * Independent thought and direction:
 * - I removed the sentence that said this page was only for YouTube.
 * - A live stream link was rejected, so the field accepts a film link. YouTube is what she posts most. TikTok is allowed too.
 * - Order is up or down by number. I did not want drag-and-drop. The save control was too close to the link field, and I sent that back.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/NowClass.php';

require_admin();
$model = new NowClass();
$sort = $model->sortMode();
$rows = $model->getAll();
$editing = isset($_GET['edit']) ? $model->getById((int) $_GET['edit']) : null;
$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Narrating Our Waka (NOW)';
$adminActive = 'now';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1>Narrating Our Waka (NOW)</h1>
    <form class="film-sort" action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate>
        <?= ask_csrf_field() ?>
        <input type="hidden" name="op" value="sort">
        <label>Order
            <select name="now_sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                <option value="custom" <?= $sort === 'custom' ? 'selected' : '' ?>>Chosen order</option>
            </select>
        </label>
        <button class="btn btn-outline btn-sm" type="submit">Apply</button>
    </form>
</div>

<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table now-list">
            <thead><tr><th class="film-name">Name</th><th class="col-tight">Added</th><th class="film-blurb">Description</th><th class="col-tight">Home</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="5" class="muted">None yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r):
                $href = now_film_href($r['youtube_url']);
            ?>
                <tr>
                    <td class="film-name">
                        <?php if ($href): ?>
                            <a href="<?= e($href) ?>" target="_blank" rel="noopener"><strong><?= e($r['title']) ?></strong></a>
                        <?php else: ?>
                            <strong><?= e($r['title']) ?></strong>
                        <?php endif; ?>
                    </td>
                    <td class="col-tight"><?= e(ask_date($r['created_at'] ?? '')) ?></td>
                    <td class="film-blurb"><span title="<?= e($r['description']) ?>"><?= e($r['description']) ?></span></td>
                    <td class="col-tight"><?= !empty($r['on_homepage']) ? 'Yes' : '<span class="muted">—</span>' ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                        <?php if ($sort === 'custom'): ?>
                            <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate>
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="move">
                                <input type="hidden" name="film_id" value="<?= (int) $r['film_id'] ?>">
                                <input type="hidden" name="dir" value="-1">
                                <button class="btn btn-outline btn-sm" type="submit">Up</button>
                            </form>
                            <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate>
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="move">
                                <input type="hidden" name="film_id" value="<?= (int) $r['film_id'] ?>">
                                <input type="hidden" name="dir" value="1">
                                <button class="btn btn-outline btn-sm" type="submit">Down</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $r['film_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate data-confirm="Remove this film from Narrating Our Waka (NOW)?">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="film_id" value="<?= (int) $r['film_id'] ?>">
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
        <h2><?= $editing ? 'Edit film' : 'Add film' ?></h2>
        <form class="form-stack" action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save">
            <input type="hidden" name="film_id" value="<?= (int) ($editing['film_id'] ?? 0) ?>">
            <label>Name<input name="title" required maxlength="160" value="<?= e($v('title')) ?>"></label>
            <label>Short description<textarea name="description" rows="4"><?= e($v('description')) ?></textarea></label>
            <label>Video link<input type="text" name="youtube_url" required value="<?= e(ask_old('link_url', $v('youtube_url'))) ?>" placeholder="YouTube, TikTok, or any video link"></label>
            <label class="check"><input type="checkbox" name="on_homepage" value="1" <?= !empty($v('on_homepage')) ? 'checked' : '' ?>> Show on homepage (up to two films)</label>
            <div class="form-actions">
                <button class="btn btn-primary btn-sm" type="submit">Save</button>
                <?php if ($editing): ?><a class="btn btn-outline btn-sm" href="now.php">Cancel</a><?php endif; ?>
            </div>
        </form>
        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_now_action.php" method="post" novalidate data-confirm="Remove this film from Narrating Our Waka (NOW)?" style="margin-top:16px">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete">
                <input type="hidden" name="film_id" value="<?= (int) $editing['film_id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
