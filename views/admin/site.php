<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Homepage frames, the about photograph, contact details, and the social links.
 *
 * Independent thought and direction:
 * - I supplied the Instagram, TikTok, Pinterest, YouTube, and LinkedIn addresses, and I rejected the placeholder icons.
 * - The homepage stays a full-bleed set of her photographs. I sent back versions that added a second hero or too much text.
 * - Those photographs still have to be there after a deploy. I reloaded the live site and they were missing.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/SiteClass.php';

require_admin();
$settings = (new SiteClass())->getSettings();
$homeSlides = ask_home_slide_frames($settings);

$socialRows = [];
foreach ([
    'Instagram' => $settings['social_instagram'] ?? '',
    'TikTok' => $settings['social_tiktok'] ?? '',
    'Pinterest' => $settings['social_pinterest'] ?? '',
    'YouTube' => $settings['social_youtube'] ?? '',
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
<form action="<?= BASE_URL ?>actions/admin_site_action.php" method="post" novalidate enctype="multipart/form-data" data-site-form>
    <?= ask_csrf_field() ?>
    <input type="hidden" name="op" value="pages">

    <h2 class="group-title">Home</h2>

    <section class="card form-stack" id="home-images" style="margin-bottom:20px">
        <h2>Homepage images</h2>
        <div class="home-slides-list" data-home-slides>
            <?php if (!$homeSlides): ?>
                <p class="muted" data-slides-empty>No images yet. Add some below.</p>
            <?php endif; ?>
            <?php foreach ($homeSlides as $i => $slide): ?>
                <?php $file = $slide['file']; ?>
                <div class="home-slide-row" data-slide-row>
                    <button type="button" class="home-slide-handle" data-slide-handle aria-label="Drag to reorder" title="Drag to reorder">⠿</button>
                    <div class="home-slide-frame" data-slide-frame title="Drag to choose what stays on screen">
                        <img src="<?= e(print_image_url($file)) ?>" alt="" data-slide-preview style="object-position: <?= (int) $slide['x'] ?>% <?= (int) $slide['y'] ?>%">
                    </div>
                    <div class="home-slide-meta">
                        <input type="hidden" name="slide_files[]" value="<?= e($file) ?>">
                        <span class="muted" style="font:500 11px var(--font-mono)"><?= e($file) ?></span>
                        <input type="hidden" name="slide_x[]" value="<?= (int) $slide['x'] ?>" data-slide-x>
                        <label class="home-slide-axis">Shift up or down
                            <input type="range" name="slide_y[]" min="0" max="100" value="<?= (int) $slide['y'] ?>" data-slide-y aria-label="Shift the photo up or down">
                        </label>
                        <div class="home-slide-moves">
                            <label class="home-slide-pos">Position
                                <input type="number" min="1" step="1" inputmode="numeric" data-slide-pos value="<?= (int) $i + 1 ?>" aria-label="Position in the sequence">
                            </label>
                            <div class="home-slide-shift">
                                <button type="button" class="btn btn-outline btn-sm" data-slide-up>Up</button>
                                <button type="button" class="btn btn-outline btn-sm" data-slide-down>Down</button>
                            </div>
                            <button type="button" class="btn btn-danger btn-sm" data-slide-remove>Remove</button>
                        </div>
                        <label>Replace<input type="file" name="slide_replace_<?= (int) $i ?>" accept="image/jpeg,image/png,image/webp" data-slide-file></label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <label style="margin-top:12px">Add images
            <input type="file" name="slide_new[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </section>

    <section class="card form-stack" style="margin-bottom:20px;max-width:720px">
        <label>Services on the homepage
            <textarea name="home_services" rows="5"><?= e($settings['home_services'] ?? "Creative consultation\nCreative research\nEvents coverage") ?></textarea>
        </label>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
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
                    <button type="button" class="btn btn-danger btn-sm" data-remove-social>Remove</button>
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
