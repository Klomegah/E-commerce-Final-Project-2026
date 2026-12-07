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
        <div class="landing-side landing-side-left"></div>
        <a class="landing-logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
        <div class="landing-side landing-side-right">
            <button type="button" class="landing-menu-btn" data-menu-open aria-expanded="false" aria-controls="landing-menu" aria-label="Open menu">
                <span class="landing-menu-bars" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
        </div>
    </header>
    <?php
    $menuId = 'landing-menu';
    $menuOnPhoto = true;
    require __DIR__ . '/partials/site_menu.php';
    unset($menuOnPhoto);
    ?>
    <?php $trustOnPhoto = true; require __DIR__ . '/partials/trusted_band.php'; unset($trustOnPhoto); ?>
</section>
<?php
$hideFooter = true;
require __DIR__ . '/layout/footer.php';
?>
