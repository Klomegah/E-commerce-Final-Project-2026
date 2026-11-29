<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$settings = (new SiteClass())->getSettings();
$socials = array_filter([
    'Instagram' => $settings['social_instagram'] ?? ASK_INSTAGRAM,
    'TikTok' => $settings['social_tiktok'] ?? '',
    'LinkedIn' => $settings['social_linkedin'] ?? '',
]);

$pageTitle = 'Contact';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Contact', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap contact-page">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Say hello</h1>

    <dl class="spec-list contact-facts">
        <dt>Email</dt>
        <dd><a href="mailto:<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></a></dd>
        <dt>Based in</dt>
        <dd><?= e(ASK_LOCATION) ?></dd>
        <?php foreach ($socials as $label => $url): ?>
            <dt><?= e($label) ?></dt>
            <dd><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></dd>
        <?php endforeach; ?>
    </dl>

    <div class="cta-pair">
        <a class="btn btn-primary" href="<?= BASE_URL ?>views/services.php#enquire">Project enquiry</a>
        <a class="btn btn-outline" href="<?= e($socials['Instagram'] ?? ASK_INSTAGRAM) ?>" target="_blank" rel="noopener">Instagram</a>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
