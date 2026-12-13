<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The studio page: the photograph, the short text, and the contact details that used to be a separate page.
 *
 * Independent thought and direction:
 * - I removed the standalone contact page and kept the details here. I asked which page the contact form was actually for.
 * - The about photograph is one she uploaded. It has to remain after a restart, which I checked on the live site.
 * - I cut extra lines. The page was saying more than she does.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
$settings = (new SiteClass())->getSettings();
$services = (new ServiceClass())->getActive();
$socials = array_filter([
    'Instagram' => $settings['social_instagram'] ?? ASK_INSTAGRAM,
    'TikTok' => $settings['social_tiktok'] ?? '',
    'Pinterest' => $settings['social_pinterest'] ?? '',
    'YouTube' => $settings['social_youtube'] ?? '',
    'LinkedIn' => $settings['social_linkedin'] ?? '',
]);
foreach (ask_credit_entries($settings['social_extra'] ?? '') as $extra) {
    if (!empty($extra['url'])) {
        $socials[$extra['name']] = $extra['url'];
    }
}

$pageTitle = 'About';
$navActive = 'about';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'About', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap" style="padding-top: clamp(28px, 4vw, 48px)">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
</section>
<section class="wrap about">
    <div class="about-photo">
        <?php if (!empty($settings['about_image'])): ?>
            <img class="print-img" src="<?= e(print_image_url($settings['about_image'])) ?>" alt="<?= e(ASK_OWNER_FULL) ?>" style="aspect-ratio:4 / 5">
        <?php else: ?>
            <?= print_visual(['image' => null, 'title' => ASK_OWNER_FULL, 'code' => '', 'print_id' => 2, 'orientation' => 'portrait']) ?>
        <?php endif; ?>
    </div>
    <div class="about-text">
        <p class="label">About</p>
        <h1><?= e($settings['about_title'] ?? ('Hi, I\'m ' . ASK_OWNER_NAME . '.')) ?></h1>
        <div class="about-body"><?= nl2br(e($settings['about_body'] ?? '')) ?></div>

        <dl class="spec-list about-facts">
            <dt>Based in</dt><dd><?= e(ASK_LOCATION) ?></dd>
            <dt>Works in</dt><dd><?= e(implode(', ', array_column($services, 'name')) ?: 'Photography, film, creative direction') ?></dd>
            <dt>Contact</dt><dd><button type="button" class="copy-email" data-copy="<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></button></dd>
            <?php foreach ($socials as $label => $url): ?>
                <dt><?= e($label) ?></dt>
                <dd><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= $label === 'Instagram' ? '@askphotos_' : e(parse_url($url, PHP_URL_HOST) ?: $label) ?></a></dd>
            <?php endforeach; ?>
        </dl>

        <div class="cta-pair">
            <a class="btn btn-primary" href="<?= BASE_URL ?>views/portfolio.php">See my work</a>
            <a class="btn btn-outline" href="<?= BASE_URL ?>views/services.php#enquire">Let's work together</a>
        </div>
        <p style="margin-top:18px"><a class="text-link" href="<?= BASE_URL ?>views/awards.php">Awards &amp; recognition</a>
            · <a class="text-link" href="<?= BASE_URL ?>views/behind.php">Behind The Image</a></p>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
