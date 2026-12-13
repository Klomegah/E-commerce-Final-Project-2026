<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The writing screen: title, body, cover, and pictures in the story.
 *
 * Independent thought and direction:
 * - I wanted publish and draft to be obvious, and the editing tools up with the writing. They were stuck at the bottom.
 * - I did not write the sample story. The screen has to save her words and her pictures, and those pictures have to remain the next day.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/BehindClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';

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

$pieces = (new SiteClass())->getPortfolio(true);
$linkedPiece = 0;
if ($editing) {
    foreach ($pieces as $piece) {
        if ((int) ($piece['behind_id'] ?? 0) === (int) $editing['behind_id']) {
            $linkedPiece = (int) $piece['item_id'];
            break;
        }
    }
}
$linkedPiece = (int) ask_old('portfolio_item_id', $linkedPiece);

$pageTitle = $editing ? 'Write · ' . $editing['title'] : 'New story';
$adminActive = 'behind';
$bodyClass = 'writer-mode';
require __DIR__ . '/../layout/admin_header.php';
?>
<link rel="stylesheet" href="<?= asset_url('css/behind_writer.css') ?>">

<form class="writer-flow" action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" novalidate enctype="multipart/form-data" data-writer>
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="save">
    <input type="hidden" name="behind_id" value="<?= (int) ($editing['behind_id'] ?? 0) ?>">
    <input type="hidden" name="from_writer" value="1">
    <input type="hidden" name="theme" value="plaster">

    <div class="writer-stage">
        <header class="writer-top">
            <div class="writer-top-left">
                <div class="writer-menu">
                    <button type="button" class="writer-menu-btn" data-writer-menu aria-expanded="false" aria-controls="writer-menu-list" aria-label="Menu">
                        <span></span><span></span><span></span>
                    </button>
                    <nav id="writer-menu-list" class="writer-menu-list" data-writer-menu-list hidden>
                        <a href="behind.php">Stories</a>
                        <a href="<?= BASE_URL ?>index.php">Home</a>
                    </nav>
                </div>
                <span class="writer-state<?= $editing && $editing['is_published'] ? ' is-live' : '' ?>"><?= $editing && $editing['is_published'] ? 'Published' : 'Draft' ?></span>
            </div>
            <div class="writer-top-right">
                <button class="btn writer-save" type="submit" name="save_mode" value="draft">Save draft</button>
                <button class="btn writer-publish" type="submit" name="save_mode" value="publish">Publish</button>
            </div>
        </header>

        <div class="writer-doc">
            <div class="writer-cover-inline" data-cover>
                <?php if ($editing && $editing['cover_image']): ?>
                    <img src="<?= e(print_image_url($editing['cover_image'])) ?>" alt="" data-preview-current>
                <?php endif; ?>
                <img class="hero-preview" data-file-preview hidden alt="">
                <div class="writer-cover-actions">
                    <label class="writer-cover-pick">
                        <span class="writer-cover-btn">Choose cover</span>
                        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-preview data-cover-input>
                    </label>
                    <span class="writer-cover-name" data-cover-name><?= $editing && $editing['cover_image'] ? 'Cover ready' : 'No file chosen' ?></span>
                    <?php if ($editing && $editing['cover_image']): ?>
                        <label class="writer-text-btn"><input type="checkbox" name="remove_cover" value="1"> Remove</label>
                    <?php endif; ?>
                </div>
            </div>
            <input class="writer-title" name="title" required maxlength="200" placeholder="Title" value="<?= e($v('title')) ?>" autocomplete="off">
            <input class="writer-excerpt" name="excerpt" maxlength="400" placeholder="Subtitle" value="<?= e($v('excerpt')) ?>" autocomplete="off">
            <label class="writer-piece">
                <select name="portfolio_item_id" aria-label="Portfolio">
                    <option value="0">Portfolio</option>
                    <?php foreach ($pieces as $piece): ?>
                        <option value="<?= (int) $piece['item_id'] ?>" <?= $linkedPiece === (int) $piece['item_id'] ? 'selected' : '' ?>><?= e($piece['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="writer-body-shell">
                <textarea name="body_html" id="behind-body"><?= e(ask_story_body_html($v('body_html'))) ?></textarea>
            </div>
        </div>

        <?php if ($editing): ?>
        <div class="writer-delete">
            <button class="btn btn-danger btn-sm" type="submit" form="delete-story">Delete story</button>
        </div>
        <?php endif; ?>
    </div>
</form>

<?php if ($editing): ?>
<form id="delete-story" action="<?= BASE_URL ?>actions/admin_behind_action.php" method="post" novalidate data-confirm="Delete this story?">
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="delete">
    <input type="hidden" name="behind_id" value="<?= (int) $editing['behind_id'] ?>">
</form>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>
<script>
var writerLight = document.documentElement.getAttribute('data-theme') === 'light';
var writerInk = writerLight ? '#161513' : '#ffffff';
var writerMuted = writerLight ? 'rgba(22,21,19,.45)' : 'rgba(255,255,255,.4)';
var writerPaper = writerLight ? '#F4F1EB' : '#1E1E1E';

function writerUploadImage(file) {
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var data = new FormData();
    var name = (file && file.name) ? file.name : 'story.jpg';
    var type = (file && file.type) || '';
    if (!/\.(jpe?g|png|webp)$/i.test(name)) {
        if (type.indexOf('png') !== -1) name = 'story.png';
        else if (type.indexOf('webp') !== -1) name = 'story.webp';
        else name = 'story.jpg';
    }
    data.append('csrf_token', token);
    data.append('image', file, name);
    return fetch((window.ASK_BASE || '/') + 'actions/admin_story_image_action.php', {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (res) {
        if (!res.ok || !res.url) throw new Error(res.message || 'Could not add the image.');
        return res.url;
    });
}

(function () {
    var btn = document.querySelector('[data-writer-menu]');
    var list = document.querySelector('[data-writer-menu-list]');
    if (!btn || !list) return;
    function setOpen(open) {
        list.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(list.hidden);
    });
    document.addEventListener('click', function (e) {
        if (!list.contains(e.target)) setOpen(false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
    });
})();

(function () {
    var cover = document.querySelector('[data-cover]');
    if (!cover) return;
    var input = cover.querySelector('[data-cover-input]');
    var name = cover.querySelector('[data-cover-name]');
    var preview = cover.querySelector('[data-file-preview]');
    var current = cover.querySelector('[data-preview-current]');
    if (!input) return;
    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (name) name.textContent = file ? file.name : 'No file chosen';
        if (!file || !preview) return;
        if (current) current.hidden = true;
        preview.hidden = false;
        preview.alt = 'Cover preview';
        var reader = new FileReader();
        reader.onload = function () { preview.src = reader.result; };
        reader.readAsDataURL(file);
    });
})();

tinymce.init({
    selector: '#behind-body',
    menubar: false,
    statusbar: false,
    branding: false,
    convert_urls: false,
    relative_urls: false,
    remove_script_host: false,
    automatic_uploads: true,
    images_reuse_filename: true,
    paste_data_images: true,
    toolbar_sticky: false,
    toolbar_mode: 'wrap',
    images_upload_handler: function (blobInfo) {
        var blob = blobInfo.blob();
        var name = blobInfo.filename() || 'story.jpg';
        var file = blob;
        try {
            file = new File([blob], name, { type: blob.type || 'image/jpeg' });
        } catch (err) {}
        return writerUploadImage(file);
    },
    plugins: 'lists link autolink image',
    toolbar: 'styles bold italic link photo bullist numlist',
    style_formats_merge: false,
    style_formats: [
        { title: 'Text', block: 'p' },
        { title: 'Heading', block: 'h2' },
        { title: 'Subheading', block: 'h3' },
        { title: 'Quote', block: 'blockquote' }
    ],
    link_default_target: '_blank',
    link_assume_external_targets: true,
    min_height: 420,
    placeholder: 'Write the story.',
    skin: writerLight ? 'oxide' : 'oxide-dark',
    content_css: writerLight ? 'default' : 'dark',
    content_style: 'html,body{background:' + writerPaper + ';}'
        + 'body{font-family:Instrument Sans,system-ui,sans-serif;font-size:18px;line-height:1.7;color:' + writerInk + ';margin:0;padding-top:.35em;}'
        + 'p{margin:0 0 1.1em;} h2{font-size:1.7rem;line-height:1.2;font-weight:700;letter-spacing:-.02em;margin:1.3em 0 .35em;}'
        + 'h3{font-size:1.2rem;line-height:1.3;font-weight:600;margin:1.2em 0 .3em;}'
        + 'blockquote{margin:1.2em 0;padding-left:1em;border-left:2px solid ' + writerMuted + ';font-size:1.2rem;line-height:1.45;}'
        + 'a{color:inherit;} img{max-width:100%;height:auto;display:block;margin:1.1em 0;}'
        + '.story-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin:1.2em 0;}'
        + '.story-gallery img{width:100%;height:180px;object-fit:cover;margin:0;}'
        + '.mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before{color:' + writerMuted + ';}',
    setup: function (editor) {
        editor.ui.registry.addButton('photo', {
            icon: 'image',
            tooltip: 'Insert image',
            onAction: function () {
                var input = document.createElement('input');
                input.type = 'file';
                input.accept = 'image/jpeg,image/png,image/webp';
                input.multiple = true;
                input.addEventListener('change', function () {
                    var files = Array.prototype.slice.call(input.files || []);
                    if (!files.length) return;
                    var chain = Promise.resolve([]);
                    files.forEach(function (file) {
                        chain = chain.then(function (urls) {
                            return writerUploadImage(file).then(function (url) {
                                urls.push(url);
                                return urls;
                            });
                        });
                    });
                    chain.then(function (urls) {
                        var safe = urls.map(function (url) {
                            return '<img src="' + String(url).replace(/"/g, '') + '" alt="">';
                        });
                        if (safe.length === 1) {
                            editor.insertContent(safe[0]);
                            return;
                        }
                        editor.insertContent('<div class="story-gallery">' + safe.join('') + '</div><p></p>');
                    }).catch(function (err) {
                        (window.askPopup || window.alert)(err.message || 'Could not add the image.');
                    });
                });
                input.click();
            }
        });
        editor.on('SetContent', function () {
            var html = editor.getContent();
            if (html.indexOf('blob:') === -1 && html.indexOf('data:image') === -1) return;
            if (!editor.uploadImages) return;
            editor.uploadImages().then(function () {
                editor.save();
            }).catch(function () {});
        });
    }
});

(function () {
    var form = document.querySelector('form[data-writer]');
    if (!form) return;
    var savingPhotos = false;
    form.addEventListener('submit', function (event) {
        var editor = window.tinymce && tinymce.get('behind-body');
        if (!editor) return;
        editor.save();
        if (savingPhotos) return;
        var html = editor.getContent();
        if (html.indexOf('blob:') === -1 && html.indexOf('data:image') === -1) return;
        event.preventDefault();
        event.stopPropagation();
        var submitter = event.submitter;
        var uploaded = editor.uploadImages ? editor.uploadImages() : Promise.resolve();
        Promise.resolve(uploaded).then(function () {
            editor.save();
            var after = editor.getContent();
            if (after.indexOf('blob:') !== -1 || after.indexOf('data:image') !== -1) {
                (window.askPopup || window.alert)('The photos could not be saved. Add them again with the image button, then save.');
                return;
            }
            savingPhotos = true;
            if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter || undefined);
            else form.submit();
            savingPhotos = false;
        }).catch(function () {
            (window.askPopup || window.alert)('The photos could not be saved. Add them again with the image button, then save.');
        });
    }, true);
})();
</script>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
