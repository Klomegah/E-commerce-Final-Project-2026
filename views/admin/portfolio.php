<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The works that feed the public portfolio.
 *
 * Independent thought and direction:
 * - I removed archive and "show on the portfolio." Uploading the work puts it on the page. She said she does not want that extra choice.
 * - The public book is the selected works. This screen should not ask the admin to pick a second destination.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/BehindClass.php';

require_admin();
$site = new SiteClass();
$items = $site->getPortfolio(false);
$behindStories = (new BehindClass())->getAllForAdmin();
$editing = isset($_GET['edit']) ? $site->getPortfolioItem((int) $_GET['edit']) : null;
$frames = $editing ? $site->getPortfolioFrames((int) $editing['item_id']) : [];
$w = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$pageTitle = 'Images';
$adminActive = 'portfolio';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Images</h1>
<div class="admin-cols">
    <section class="card table-scroll">
        <table class="table">
            <thead><tr><th></th><th>Title</th><th>Year</th><th>Home</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $i): ?>
                <tr>
                    <?php
                    $thumb = trim((string) ($i['image'] ?? ''));
                    if ($thumb === '') {
                        $thumbFrames = $site->getPortfolioFrames((int) $i['item_id']);
                        $thumb = trim((string) ($thumbFrames[0]['image'] ?? ''));
                    }
                    ?>
                    <td class="thumb-cell"><?= print_visual(['image' => $thumb, 'title' => $i['title'], 'code' => '', 'print_id' => $i['item_id'], 'orientation' => 'square']) ?></td>
                    <td><?= e($i['title']) ?></td>
                    <td><?= e($i['year_made'] ?: '-') ?></td>
                    <td><?= !empty($i['on_homepage']) ? 'Yes' : '<span class="muted">—</span>' ?></td>
                    <td class="row-actions">
                        <div class="act-pair">
                            <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate>
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="move_portfolio">
                                <input type="hidden" name="item_id" value="<?= (int) $i['item_id'] ?>">
                                <input type="hidden" name="dir" value="-1">
                                <button class="btn btn-outline btn-sm" type="submit">Up</button>
                            </form>
                            <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate>
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="move_portfolio">
                                <input type="hidden" name="item_id" value="<?= (int) $i['item_id'] ?>">
                                <input type="hidden" name="dir" value="1">
                                <button class="btn btn-outline btn-sm" type="submit">Down</button>
                            </form>
                            <a class="btn btn-edit btn-sm" href="?edit=<?= (int) $i['item_id'] ?>">Edit</a>
                            <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate data-confirm="Delete this work?">
                                <?= ask_csrf_field() ?>
                                <input type="hidden" name="op" value="delete_portfolio">
                                <input type="hidden" name="item_id" value="<?= (int) $i['item_id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Edit ' . e($editing['title']) : 'Add work' ?></h2>
        <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate enctype="multipart/form-data" class="form-stack">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="portfolio">
            <input type="hidden" name="item_id" value="<?= (int) ($editing['item_id'] ?? 0) ?>">
            <label>Title<input name="title" required value="<?= e($w('title')) ?>"></label>
            <label>Client / context<input name="client" value="<?= e($w('client')) ?>"></label>
            <label>Year<input type="number" name="year_made" min="1950" max="<?= date('Y') ?>" value="<?= e($w('year_made')) ?>"></label>
            <label>Description<textarea name="description" rows="3"><?= e($w('description')) ?></textarea></label>
            <?php if ($editing && $editing['image']): ?><img src="<?= e(print_image_url($editing['image'])) ?>" alt="" class="hero-preview" data-preview-current><?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <label>Poster photo<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview></label>
            <p class="hint">This is the picture on the portfolio. Opening it shows the rest of the set.</p>
            <?php if ($frames): ?>
                <div class="frame-picks">
                    <?php foreach ($frames as $frame): ?>
                        <label class="frame-pick">
                            <img src="<?= e(print_image_url($frame['image'])) ?>" alt="">
                            <span><input type="checkbox" name="remove_frame[]" value="<?= (int) $frame['frame_id'] ?>"> Remove</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label>More photographs in this work
                <input type="file" name="frames[]" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            <label>Film link<input type="url" name="video_url" placeholder="YouTube or Vimeo" value="<?= e($w('video_url')) ?>"></label>
            <div class="form-2">
                <label>Publication
                    <input name="press_label" placeholder="e.g. Photo Vogue" value="<?= e($w('press_label')) ?>">
                </label>
                <label>Publication link
                    <input type="url" name="press_url" placeholder="https://…" value="<?= e($w('press_url')) ?>">
                </label>
            </div>
            <h2>Connect</h2>
            <label class="check"><input type="checkbox" name="on_homepage" value="1" <?= !empty($w('on_homepage')) ? 'checked' : '' ?>> Show on the homepage</label>
            <label>Behind The Image
                <select name="behind_id">
                    <option value="0">None</option>
                    <?php foreach ($behindStories as $s): ?>
                        <option value="<?= (int) $s['behind_id'] ?>" <?= (int) $w('behind_id') === (int) $s['behind_id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary btn-sm">Save</button>
        </form>
        <?php if ($editing): ?>
            <form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate data-confirm="Remove this work from the portfolio?">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="delete_portfolio">
                <input type="hidden" name="item_id" value="<?= (int) $editing['item_id'] ?>">
                <div class="form-actions">
                    <button class="btn btn-danger btn-sm">Delete</button>
                    <a class="btn btn-outline btn-sm" href="portfolio.php">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
