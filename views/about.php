<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/../classes/CreditClass.php';

$settings = (new SiteClass())->getSettings();
$services = (new ServiceClass())->getActive();
$creditModel = new CreditClass();
$creditModel->seedFromSettings($settings);
$pressRows = $creditModel->getByKind('press', true, true);
$clientRows = $creditModel->getByKind('client', true, true);
$trustedLogos = array_map('credit_to_brand_entry', array_merge($pressRows, $clientRows));
$creditsUrl = BASE_URL . 'views/credits.php';
$socials = array_filter([
    'Instagram' => $settings['social_instagram'] ?? ASK_INSTAGRAM,
    'TikTok' => $settings['social_tiktok'] ?? '',
    'Pinterest' => $settings['social_pinterest'] ?? '',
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
            <dt>Contact</dt><dd><a href="mailto:<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></a></dd>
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
<?php require __DIR__ . '/partials/trusted_band.php'; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
