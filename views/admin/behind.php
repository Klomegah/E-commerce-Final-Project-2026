<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The story list: draft, published, and delete.
 *
 * Independent thought and direction:
 * - Only stories saved here appear on the public page. I rejected a list that invented posts.
 * - I reported stories that did not show on the admin list or on the public page after the images failed to save.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$model = new BehindClass();
$rows = $model->getAllForAdmin();

$pageTitle = 'Behind The Image';
$adminActive = 'behind';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1>Behind The Image</h1>
    <a class="btn btn-primary btn-sm" href="behind_write.php">+ New story</a>
</div>

<div class="card table-scroll">
    <table class="table">
        <thead><tr><th>Picture</th><th>Title</th><th>Status</th><th>Updated</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">No stories yet.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr class="<?= $r['is_published'] ? '' : 'row-muted' ?>">
                <td>
                    <?php $cover = ask_story_cover($r); ?>
                    <?php if ($cover !== ''): ?>
                        <img class="story-admin-thumb" src="<?= e(print_image_url($cover)) ?>" alt="">
                    <?php else: ?>
                        <span class="muted">No picture</span>
                    <?php endif; ?>
                </td>
                <td><?= e($r['title']) ?></td>
                <td><?= $r['is_published'] ? 'Published' : 'Draft' ?></td>
                <td><?= e(ask_admin_datetime($r['updated_at'])) ?></td>
                <td class="row-actions">
                    <div class="act-pair">
                        <a class="btn btn-edit btn-sm" href="behind_write.php?id=<?= (int) $r['behind_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" novalidate data-confirm="Delete this story?">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="behind_id" value="<?= (int) $r['behind_id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
