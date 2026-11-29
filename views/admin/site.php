<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/SiteClass.php';

require_admin();
$settings = (new SiteClass())->getSettings();
$homeSlides = ask_home_slides($settings);
$homeSubtitle = trim((string) ($settings['home_subtitle'] ?? ''));
if ($homeSubtitle === '') {
    $homeSubtitle = 'Documentary photographer based in Accra';
}

$pageTitle = 'Home & About';
$adminActive = 'site';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Home &amp; About</h1>
<form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" enctype="multipart/form-data">
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="pages">

    <h2 class="group-title">Home</h2>
    <p class="notice">Full-bleed images fade slowly into each other on the homepage (not a carousel). Up to 5 photos. Use <strong>Move up</strong> / <strong>Move down</strong> (or drag ⠿) to change the order they appear in the fade.</p>

    <section class="card form-stack" style="margin-bottom:20px;max-width:720px">
        <label>Subtitle under AskPhotos
            <input name="home_subtitle" value="<?= e($homeSubtitle) ?>" maxlength="160" placeholder="Documentary photographer based in Accra">
        </label>
    </section>

    <section class="card form-stack" style="margin-bottom:20px">
        <h2>Homepage images</h2>
        <div class="home-slides-list" data-home-slides>
            <?php if (!$homeSlides): ?>
                <p class="muted" data-slides-empty>No images yet — add up to 5 below.</p>
            <?php endif; ?>
            <?php foreach ($homeSlides as $i => $file): ?>
                <div class="home-slide-row" data-slide-row>
                    <button type="button" class="home-slide-handle" data-slide-handle aria-label="Drag to reorder" title="Drag to reorder">⠿</button>
                    <img src="<?= e(print_image_url($file)) ?>" alt="" class="home-slide-thumb">
                    <div class="home-slide-meta">
                        <input type="hidden" name="slide_files[]" value="<?= e($file) ?>">
                        <span class="muted" style="font:500 11px var(--font-mono)"><?= e($file) ?></span>
                        <label class="check"><input type="checkbox" name="slide_remove[]" value="<?= e($file) ?>"> Remove</label>
                        <label>Replace<input type="file" name="slide_replace_<?= (int) $i ?>" accept="image/jpeg,image/png,image/webp"></label>
                    </div>
                    <div class="home-slide-moves">
                        <button type="button" class="btn btn-outline btn-sm" data-slide-up>Move up</button>
                        <button type="button" class="btn btn-outline btn-sm" data-slide-down>Move down</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($homeSlides) < 5): ?>
            <label style="margin-top:12px">Add images
                <input type="file" name="slide_new[]" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            <p class="muted" style="margin:4px 0 0">You can add <?= 5 - count($homeSlides) ?> more.</p>
        <?php else: ?>
            <p class="muted" style="margin-top:12px">Five images in use. Remove one to add another.</p>
        <?php endif; ?>
    </section>

    <section class="card form-stack" style="max-width:560px;margin-bottom:20px">
        <label>Footer line<textarea name="footer_blurb" rows="2"><?= e($settings['footer_blurb'] ?? '') ?></textarea></label>
    </section>

    <p class="notice">Press &amp; client logos are managed in <a class="text-link" href="<?= BASE_URL ?>views/admin/credits.php">Credits</a>.</p>

    <h2 class="group-title">About</h2>
    <div class="admin-cols">
        <section class="card form-stack">
            <label>Heading<input name="about_title" value="<?= e($settings['about_title'] ?? '') ?>"></label>
            <label>Bio<textarea name="about_body" rows="9"><?= e($settings['about_body'] ?? '') ?></textarea></label>
        </section>
        <section class="card form-stack">
            <h2>Portrait</h2>
            <?php if (!empty($settings['about_image'])): ?>
                <img src="<?= e(print_image_url($settings['about_image'])) ?>" alt="" class="hero-preview" data-preview-current>
                <label class="check"><input type="checkbox" name="remove_about" value="1"> Remove</label>
            <?php endif; ?>
            <img class="hero-preview" data-file-preview hidden alt="">
            <input type="file" name="about_image" accept="image/jpeg,image/png,image/webp" data-preview>
        </section>
    </div>

    <h2 class="group-title">Social links</h2>
    <section class="card form-stack" style="max-width:560px">
        <label>Instagram<input type="url" name="social_instagram" value="<?= e($settings['social_instagram'] ?? '') ?>" placeholder="https://www.instagram.com/askphotos_/"></label>
        <label>TikTok<input type="url" name="social_tiktok" value="<?= e($settings['social_tiktok'] ?? '') ?>"></label>
        <label>Pinterest<input type="url" name="social_pinterest" value="<?= e($settings['social_pinterest'] ?? '') ?>"></label>
        <label>LinkedIn<input type="url" name="social_linkedin" value="<?= e($settings['social_linkedin'] ?? '') ?>"></label>

        <?php
        $extraSocials = ask_credit_entries($settings['social_extra'] ?? '');
        if (!$extraSocials) {
            $extraSocials = [['name' => '', 'url' => '']];
        }
        ?>
        <div data-social-extra-list>
            <?php foreach ($extraSocials as $n => $row): ?>
                <div class="form-2" data-social-extra-row style="align-items:end">
                    <label>Label<input name="social_extra_rows[<?= (int) $n ?>][label]" value="<?= e($row['name'] ?? '') ?>" placeholder="YouTube"></label>
                    <label>URL<input type="url" name="social_extra_rows[<?= (int) $n ?>][url]" value="<?= e($row['url'] ?? '') ?>" placeholder="https://"></label>
                    <button type="button" class="link-btn danger" data-remove-social style="margin-bottom:10px">Remove</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-add-social>+ Add social</button>

        <label>Timezone
            <input name="owner_timezone" value="<?= e($settings['owner_timezone'] ?? ASK_OWNER_TZ) ?>" placeholder="Africa/Accra">
        </label>
    </section>
    <script>
    (function () {
        var list = document.querySelector('[data-social-extra-list]');
        var add = document.querySelector('[data-add-social]');
        if (list && add) {
            function reindex() {
                Array.prototype.forEach.call(list.querySelectorAll('[data-social-extra-row]'), function (row, i) {
                    row.querySelectorAll('[name]').forEach(function (el) {
                        el.name = el.name.replace(/social_extra_rows\[\d+]/, 'social_extra_rows[' + i + ']');
                    });
                });
            }
            function bind(row) {
                var rm = row.querySelector('[data-remove-social]');
                if (!rm) return;
                rm.addEventListener('click', function () {
                    if (list.querySelectorAll('[data-social-extra-row]').length <= 1) {
                        row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                        return;
                    }
                    row.remove();
                    reindex();
                });
            }
            list.querySelectorAll('[data-social-extra-row]').forEach(bind);
            add.addEventListener('click', function () {
                var first = list.querySelector('[data-social-extra-row]');
                if (!first) return;
                var clone = first.cloneNode(true);
                clone.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                list.appendChild(clone);
                reindex();
                bind(clone);
            });
        }

        var slides = document.querySelector('[data-home-slides]');
        if (!slides) return;

        function reindexReplace() {
            Array.prototype.forEach.call(slides.querySelectorAll('[data-slide-row]'), function (row, i) {
                var file = row.querySelector('input[type="file"]');
                if (file) file.name = 'slide_replace_' + i;
            });
        }

        function moveRow(row, dir) {
            if (dir < 0 && row.previousElementSibling) {
                slides.insertBefore(row, row.previousElementSibling);
            } else if (dir > 0 && row.nextElementSibling) {
                slides.insertBefore(row.nextElementSibling, row);
            }
            reindexReplace();
        }

        slides.addEventListener('click', function (e) {
            var up = e.target.closest('[data-slide-up]');
            var down = e.target.closest('[data-slide-down]');
            var row = e.target.closest('[data-slide-row]');
            if (!row) return;
            if (up) moveRow(row, -1);
            if (down) moveRow(row, 1);
        });

        var dragRow = null;
        slides.addEventListener('dragstart', function (e) {
            var row = e.target.closest('[data-slide-row]');
            if (!row) return;
            dragRow = row;
            row.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        slides.addEventListener('dragend', function () {
            if (dragRow) dragRow.classList.remove('is-dragging');
            dragRow = null;
            reindexReplace();
        });
        slides.addEventListener('dragover', function (e) {
            e.preventDefault();
            var over = e.target.closest('[data-slide-row]');
            if (!dragRow || !over || over === dragRow) return;
            var rect = over.getBoundingClientRect();
            var before = (e.clientY - rect.top) < rect.height / 2;
            slides.insertBefore(dragRow, before ? over : over.nextSibling);
        });
        slides.querySelectorAll('[data-slide-row]').forEach(function (row) {
            row.setAttribute('draggable', 'true');
        });
    })();
    </script>

    <p style="margin-top:20px"><button class="btn btn-primary">Save</button></p>
</form>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
