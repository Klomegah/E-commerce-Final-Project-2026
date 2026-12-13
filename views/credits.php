<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The client and press list, separate from awards, with a link on each piece of work.
 *
 * Independent thought and direction:
 * - I asked whether this page was the same as awards. It is not. Awards stay on their own page.
 * - One organisation can have several jobs. I asked how that link opens the work without a new account per job.
 * - I stopped a version that put the client names on top of the photographs.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/CreditClass.php';

$settings = (new SiteClass())->getSettings();
$credits = new CreditClass();
$credits->seedFromSettings($settings);
$press = array_map('credit_to_brand_entry', $credits->getByKind('press', true));
$clients = array_map('credit_to_brand_entry', $credits->getByKind('client', true));

$pageTitle = 'Credits';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Credits', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap credits-page">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Credits</h1>

    <?php if ($press): ?>
    <div class="credits-block">
        <h2>Featured in</h2>
        <ul class="logo-grid logo-grid-lg">
            <?php foreach ($press as $brandEntry):
                $brandFallback = BASE_URL . 'views/credits.php';
                require __DIR__ . '/partials/brand_mark.php';
            endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if ($clients): ?>
    <div class="credits-block">
        <h2>Worked with</h2>
        <ul class="logo-grid logo-grid-lg">
            <?php foreach ($clients as $brandEntry):
                $brandFallback = BASE_URL . 'views/credits.php';
                require __DIR__ . '/partials/brand_mark.php';
            endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
