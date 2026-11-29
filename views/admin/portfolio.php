<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/PrintClass.php';

require_admin();
$site = new SiteClass();
$categories = (new PrintClass())->getCollections('portfolio');
$items = $site->getPortfolio(false);
$editing = isset($_GET['edit']) ? $site->getPortfolioItem((int) $_GET['edit']) : null;
$w = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Portfolio';
$adminActive = 'portfolio';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Portfolio</h1>
<div class="admin-cols">
    <section class="card">
        <table class="table">
            <thead><tr><th></th><th>Title</th><th>Category</th><th>Year</th><th>Shown as</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $i): ?>
                <tr class="<?= $i['is_active'] ? '' : 'row-muted' ?>">
                    <td class="thumb-cell"><?= print_visual(['image' => $i['image'], 'title' => $i['title'], 'code' => '', 'print_id' => $i['item_id'], 'orientation' => 'square']) ?></td>
                    <td><?= e($i['title']) ?></td>
                    <td><?= e($i['category'] ?: '-') ?></td>
                    <td><?= e($i['year_made'] ?: '-') ?></td>
                    <td><?= !$i['is_active'] ? 'Hidden' : ($i['is_featured'] ? 'Featured' : 'Archive') ?></td>
                    <td class="row-actions">
                        <a href="?edit=<?= (int) $i['item_id'] ?>">Edit</a>
                        <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" onsubmit="return confirm('Delete this work?')">
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="delete_portfolio">
                            <input type="hidden" name="item_id" value="<?= (int) $i['item_id'] ?>">
                            <button class="link-btn danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['title']) : 'Add work' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" enctype="multipart/form-data" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="portfolio">
            <input type="hidden" name="item_id" value="<?= (int) ($editing['item_id'] ?? 0) ?>">
            <label>Title<input name="title" required value="<?= e($w('title')) ?>"></label>
            <div class="form-2">
                <label>Category
                    <select name="collection_id">
                        <option value="0">None</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['collection_id'] ?>" <?= (int) $w('collection_id') === (int) $c['collection_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Client / context<input name="client" value="<?= e($w('client')) ?>"></label>
            </div>
            <label>Year<input type="number" name="year_made" min="1950" max="<?= date('Y') ?>" value="<?= e($w('year_made')) ?>"></label>
            <label>Description<textarea name="description" rows="3"><?= e($w('description')) ?></textarea></label>
            <?php if ($editing && $editing['image']): ?><img src="<?= e(print_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current><?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <label>Photo<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview></label>
            <label>Film link<input type="url" name="video_url" placeholder="YouTube or Vimeo" value="<?= e($w('video_url')) ?>"></label>
            <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $w('is_featured') ? 'checked' : '' ?>> Featured</label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= $w('is_active', 1) ? 'checked' : '' ?>> Live</label>
            <button class="btn btn-primary btn-sm">Save</button>
        </form>
        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" onsubmit="return confirm('Remove this work from the portfolio?')">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete_portfolio">
                <input type="hidden" name="item_id" value="<?= (int) $editing['item_id'] ?>">
                <button class="link-btn danger">Delete</button> · <a href="portfolio.php" class="muted">Cancel</a>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
