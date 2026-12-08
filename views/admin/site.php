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

$socialRows = [];
foreach ([
    'Instagram' => $settings['social_instagram'] ?? '',
    'TikTok' => $settings['social_tiktok'] ?? '',
    'Pinterest' => $settings['social_pinterest'] ?? '',
    'LinkedIn' => $settings['social_linkedin'] ?? '',
] as $label => $url) {
    if (trim((string) $url) !== '') {
        $socialRows[] = ['name' => $label, 'url' => $url];
    }
}
foreach (ask_credit_entries($settings['social_extra'] ?? '') as $extra) {
    if (!empty($extra['url'])) {
        $socialRows[] = ['name' => $extra['name'], 'url' => $extra['url']];
    }
}
if (!$socialRows) {
    $socialRows = [['name' => '', 'url' => '']];
}

$pageTitle = 'Home & About';
$adminActive = 'site';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Home &amp; About</h1>
<form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" enctype="multipart/form-data" data-site-form>
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="pages">

    <h2 class="group-title">Home</h2>
    <p class="notice">These photographs fill the homepage and crossfade, one at a time. Add as many as you want. Drag ⠿ or use Move up / down to reorder.</p>

    <section class="card form-stack" style="margin-bottom:20px;max-width:720px">
        <label>Line on the homepage photograph
            <input name="home_subtitle" value="<?= e($homeSubtitle === 'Documentary photographer based in Accra' ? 'Photography, creative direction, film.' : $homeSubtitle) ?>" maxlength="160" placeholder="Photography, creative direction, film.">
        </label>
    </section>

    <section class="card form-stack" style="margin-bottom:20px">
        <h2>Homepage images</h2>
        <div class="home-slides-list" data-home-slides>
            <?php if (!$homeSlides): ?>
                <p class="muted" data-slides-empty>No images yet. Add some below.</p>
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
        <label style="margin-top:12px">Add images
            <input type="file" name="slide_new[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        <p class="muted" style="margin:4px 0 0">Choose one or several. They join the sequence in the order you save them.</p>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </section>

    <section class="card form-stack" style="margin-bottom:20px;max-width:720px">
        <label>Services on the homepage
            <textarea name="home_services" rows="5"><?= e($settings['home_services'] ?? "Creative consultation\nCreative research\nEvents coverage") ?></textarea>
        </label>
        <p class="muted" style="margin:4px 0 0">One line each. These roll under Prints. Add or remove lines here.</p>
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
            <button class="btn btn-primary btn-sm" type="submit">Save</button>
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

    <h2 class="group-title">Socials</h2>
    <section class="card form-stack" style="max-width:560px">
        <div data-social-list>
            <?php foreach ($socialRows as $n => $row): ?>
                <div class="social-row" data-social-row>
                    <label>Name<input name="social_rows[<?= (int) $n ?>][label]" value="<?= e($row['name'] ?? '') ?>" placeholder="Instagram"></label>
                    <label>URL<input type="url" name="social_rows[<?= (int) $n ?>][url]" value="<?= e($row['url'] ?? '') ?>" placeholder="https://"></label>
                    <button type="button" class="link-btn danger" data-remove-social>Remove</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-add-social>+ Add social</button>

        <label>Timezone
            <input name="owner_timezone" value="<?= e($settings['owner_timezone'] ?? ASK_OWNER_TZ) ?>" placeholder="Africa/Accra">
        </label>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </section>
</form>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
