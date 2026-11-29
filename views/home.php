<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$settings = (new SiteClass())->getSettings();
$slides = ask_home_slides($settings);
$subtitle = trim((string) ($settings['home_subtitle'] ?? ''));
if ($subtitle === '') {
    $subtitle = 'Documentary photographer based in Accra';
}

$isLanding = true;
$pageTitle = ASK_SITE_NAME;
require __DIR__ . '/layout/header.php';
?>
<section class="landing" data-landing>
    <div class="landing-stage" data-landing-stage aria-hidden="true">
        <?php if ($slides): ?>
            <?php foreach ($slides as $i => $file): ?>
                <img class="landing-slide<?= $i === 0 ? ' is-active' : '' ?>"
                     src="<?= e(print_image_url($file)) ?>"
                     alt=""
                     <?= $i === 0 ? '' : 'loading="lazy"' ?>>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="landing-slide is-active landing-fallback"></div>
        <?php endif; ?>
    </div>

    <header class="landing-chrome">
        <div class="landing-brand">
            <a class="landing-logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
            <p class="landing-sub"><?= e($subtitle) ?></p>
        </div>
        <button type="button" class="landing-menu-btn" data-landing-menu-open aria-expanded="false" aria-controls="landing-menu">Menu</button>
    </header>
</section>

<div class="landing-menu" id="landing-menu" data-landing-menu hidden>
    <div class="landing-menu-panel">
        <button type="button" class="landing-menu-close" data-landing-menu-close aria-label="Close">Close</button>
        <nav class="landing-menu-nav" aria-label="Site">
            <a href="<?= BASE_URL ?>views/portfolio.php">Portfolio</a>
            <a href="<?= BASE_URL ?>views/shop.php">Shop</a>
            <a href="<?= BASE_URL ?>views/services.php">Services</a>
            <a href="<?= BASE_URL ?>views/about.php">About</a>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?><?= is_logged_in() ? 'views/account.php' : 'views/login.php' ?>"><?= is_logged_in() ? 'Account' : 'Sign in' ?></a>
                <a href="<?= BASE_URL ?>views/cart.php">Cart<?= !empty($cartCount) ? ' (' . (int) $cartCount . ')' : '' ?></a>
            <?php endif; ?>
        </nav>
    </div>
</div>
<?php
$hideFooter = true;
require __DIR__ . '/layout/footer.php';
?>
