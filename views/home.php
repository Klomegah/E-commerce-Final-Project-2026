<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/CreditClass.php';

$settings = (new SiteClass())->getSettings();
$slides = ask_home_slides($settings);
$creditModel = new CreditClass();
$creditModel->seedFromSettings($settings);
$trustedLogos = array_map('credit_to_brand_entry', array_merge(
    $creditModel->getByKind('press', true, true),
    $creditModel->getByKind('client', true, true)
));
$creditsUrl = BASE_URL . 'views/credits.php';

$isLanding = true;
$pageTitle = ASK_SITE_NAME;
$crumbLabel = 'Home';
require __DIR__ . '/layout/header.php';
?>
<section class="landing" data-landing>
    <div class="landing-stage" data-landing-stage aria-hidden="true">
        <?php if ($slides): ?>
            <?php foreach ($slides as $i => $file): ?>
                <img class="landing-slide<?= $i === 0 ? ' is-active' : '' ?>"
                     src="<?= e(print_image_url($file)) ?>"
                     alt=""
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="landing-slide is-active landing-fallback"></div>
        <?php endif; ?>
    </div>

    <header class="landing-chrome">
        <div class="landing-side landing-side-left">
            <a class="landing-nav-link" href="<?= BASE_URL ?>views/portfolio.php">Portfolio</a>
            <a class="landing-nav-link" href="<?= BASE_URL ?>views/shop.php">Shop</a>
        </div>
        <a class="landing-logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
        <div class="landing-side landing-side-right">
            <a class="landing-nav-link" href="<?= BASE_URL ?>views/services.php">Services</a>
            <a class="landing-nav-link" href="<?= BASE_URL ?>views/about.php">About</a>
            <?php if (is_admin()): ?>
                <a class="landing-nav-link" href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
            <?php else: ?>
                <a class="landing-icon icon-btn" href="<?= BASE_URL ?><?= is_logged_in() ? 'views/account.php' : 'views/login.php' ?>" aria-label="<?= is_logged_in() ? 'My account' : 'Sign in' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
            <?php endif; ?>
        </div>
    </header>
    <?php $trustOnPhoto = true; require __DIR__ . '/partials/trusted_band.php'; unset($trustOnPhoto); ?>
</section>
<?php
$hideFooter = true;
require __DIR__ . '/layout/footer.php';
?>
