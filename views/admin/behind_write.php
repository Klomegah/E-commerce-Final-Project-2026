<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/BehindClass.php';
require_once __DIR__ . '/../../classes/PrintClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';
require_once __DIR__ . '/../../classes/ExhibitionClass.php';

require_admin();
$model = new BehindClass();
$id = (int) ($_GET['id'] ?? 0);
$editing = $id ? $model->getById($id) : null;
if ($id && !$editing) {
    ask_not_found();
}

$v = function ($key, $default = '') use ($editing) {
    return ask_old($key, $editing[$key] ?? $default);
};

$links = $editing ? $model->getLinks((int) $editing['behind_id']) : [];
/* One empty row to start; more only via + Add link. */
if (!$links) {
    $links = [['link_type' => 'url', 'label' => '', 'url' => '', 'ref_id' => 0]];
}

$prints = (new PrintClass())->getAllForAdmin();
$portfolio = (new SiteClass())->getPortfolio(false);
$exhibitions = (new ExhibitionClass())->getAll(false);
$stories = $model->getAllForAdmin();

$linkTypes = [
    'url' => 'URL',
    'print' => 'Print',
    'portfolio' => 'Portfolio',
    'exhibition' => 'Exhibition',
    'behind' => 'Story',
];

$pageTitle = $editing ? 'Write · ' . $editing['title'] : 'New story';
$adminActive = 'behind';
require __DIR__ . '/../layout/admin_header.php';
?>
<link rel="stylesheet" href="<?= asset_url('css/behind_writer.css') ?>">

<form class="writer-flow" action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" enctype="multipart/form-data" data-writer>
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="save">
    <input type="hidden" name="behind_id" value="<?= (int) ($editing['behind_id'] ?? 0) ?>">
    <input type="hidden" name="from_writer" value="1">
    <input type="hidden" name="theme" value="plaster">

    <header class="writer-top">
        <div class="writer-top-left">
            <a class="muted" href="behind.php">← Stories</a>
            <span class="writer-status"><?= $editing ? 'Editing' : 'New' ?></span>
        </div>
        <div class="writer-top-right">
            <label class="check writer-pub"><input type="checkbox" name="is_published" value="1" <?= $editing && $editing['is_published'] ? 'checked' : '' ?>> Publish</label>
            <button class="btn btn-outline btn-sm" type="submit" name="save_mode" value="draft">Save draft</button>
            <button class="btn btn-primary btn-sm" type="submit" name="save_mode" value="publish">Save</button>
        </div>
    </header>

    <div class="writer-doc">
        <input class="writer-title" name="title" required maxlength="200" placeholder="Title" value="<?= e($v('title')) ?>" autocomplete="off">
        <input class="writer-excerpt" name="excerpt" maxlength="400" placeholder="Subtitle" value="<?= e($v('excerpt')) ?>" autocomplete="off">

        <div class="writer-cover-inline">
            <?php if ($editing && $editing['cover_image']): ?>
                <img src="<?= e(print_image_url($editing['cover_image'])) ?>" alt="" data-preview-current>
            <?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <div class="writer-cover-actions">
                <label>Cover<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-preview></label>
                <?php if ($editing && $editing['cover_image']): ?>
                    <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove</label>
                <?php endif; ?>
            </div>
        </div>

        <div class="writer-body-shell">
            <textarea name="body_html" id="behind-body"><?= e($v('body_html')) ?></textarea>
        </div>
    </div>

    <div class="writer-foot card">
        <h2>Links</h2>
        <div data-link-list>
            <?php foreach ($links as $n => $link): ?>
                <div class="writer-link" data-link-row>
                    <input name="links[<?= $n ?>][label]" value="<?= e($link['label'] ?? '') ?>" placeholder="Label">
                    <select name="links[<?= $n ?>][link_type]" data-link-type>
                        <?php foreach ($linkTypes as $key => $label): ?>
                            <option value="<?= $key ?>" <?= ($link['link_type'] ?? 'url') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input name="links[<?= $n ?>][url]" value="<?= e($link['url'] ?? '') ?>" placeholder="https://" data-link-url>
                    <select name="links[<?= $n ?>][ref_id]" data-link-ref>
                        <option value="0">Choose…</option>
                        <optgroup label="Prints">
                            <?php foreach ($prints as $p): ?>
                                <option value="<?= (int) $p['print_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $p['print_id'] && ($link['link_type'] ?? '') === 'print' ? 'selected' : '' ?>><?= e($p['title']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Portfolio">
                            <?php foreach ($portfolio as $w): ?>
                                <option value="<?= (int) $w['item_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $w['item_id'] && ($link['link_type'] ?? '') === 'portfolio' ? 'selected' : '' ?>><?= e($w['title']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Exhibitions">
                            <?php foreach ($exhibitions as $ex): ?>
                                <option value="<?= (int) $ex['exhibition_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $ex['exhibition_id'] && ($link['link_type'] ?? '') === 'exhibition' ? 'selected' : '' ?>><?= e($ex['title']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Stories">
                            <?php foreach ($stories as $s): ?>
                                <?php if ($editing && (int) $s['behind_id'] === (int) $editing['behind_id']) continue; ?>
                                <option value="<?= (int) $s['behind_id'] ?>" <?= (int) ($link['ref_id'] ?? 0) === (int) $s['behind_id'] && ($link['link_type'] ?? '') === 'behind' ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <button type="button" class="link-btn danger" data-remove-link>Remove</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-add-link>+ Add link</button>
    </div>
</form>

<?php if ($editing): ?>
<form action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" onsubmit="return confirm('Delete this story?')" style="width:min(720px,100%);margin:16px auto 0">
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="delete">
    <input type="hidden" name="behind_id" value="<?= (int) $editing['behind_id'] ?>">
    <button class="link-btn danger" type="submit">Delete story</button>
</form>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
    selector: '#behind-body',
    menubar: false,
    statusbar: false,
    branding: false,
    convert_urls: false,
    plugins: 'lists link image autolink',
    toolbar: 'styles | bold italic | link image | bullist numlist | removeformat',
    link_default_target: '_blank',
    link_assume_external_targets: true,
    height: 480,
    placeholder: 'Start writing…',
    content_style: 'body{font-family:DM Sans,system-ui,sans-serif;font-size:1.05rem;line-height:1.7;color:#1a1612;max-width:100%;margin:0;} a{color:#D1431F;} p{margin:0 0 1em;} img{max-width:100%;height:auto;}'
});

(function () {
    document.querySelectorAll('button[name="save_mode"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var pub = document.querySelector('input[name="is_published"]');
            if (!pub) return;
            if (btn.value === 'publish') pub.checked = true;
            if (btn.value === 'draft') pub.checked = false;
        });
    });

    var list = document.querySelector('[data-link-list]');
    var addBtn = document.querySelector('[data-add-link]');
    if (!list || !addBtn) return;

    function reindex() {
        Array.prototype.forEach.call(list.querySelectorAll('[data-link-row]'), function (row, i) {
            row.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(/links\[\d+]/, 'links[' + i + ']');
            });
        });
    }
    function bindRow(row) {
        var type = row.querySelector('[data-link-type]');
        var url = row.querySelector('[data-link-url]');
        var ref = row.querySelector('[data-link-ref]');
        var sync = function () {
            var isUrl = !type || type.value === 'url';
            if (url) url.hidden = !isUrl;
            if (ref) ref.hidden = isUrl;
        };
        if (type) type.addEventListener('change', sync);
        sync();
        var rm = row.querySelector('[data-remove-link]');
        if (rm) {
            rm.addEventListener('click', function () {
                if (list.querySelectorAll('[data-link-row]').length <= 1) {
                    row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                    if (type) type.value = 'url';
                    if (ref) ref.value = '0';
                    sync();
                    return;
                }
                row.remove();
                reindex();
            });
        }
    }
    list.querySelectorAll('[data-link-row]').forEach(bindRow);
    addBtn.addEventListener('click', function () {
        var first = list.querySelector('[data-link-row]');
        if (!first) return;
        var clone = first.cloneNode(true);
        clone.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        var sel = clone.querySelectorAll('select');
        if (sel[0]) sel[0].value = 'url';
        if (sel[1]) sel[1].value = '0';
        list.appendChild(clone);
        reindex();
        bindRow(clone);
    });
})();
</script>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
