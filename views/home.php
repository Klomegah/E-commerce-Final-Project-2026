<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/CreditClass.php';

$settings = (new SiteClass())->getSettings();
$creditModel = new CreditClass();
$creditModel->seedFromSettings($settings);
$trustedLogos = array_map('credit_to_brand_entry', array_merge(
    $creditModel->getByKind('press', true, true),
    $creditModel->getByKind('client', true, true)
));
$creditsUrl = BASE_URL . 'views/credits.php';
$slides = ask_home_slides($settings);
$prints = (new PrintClass())->getShopPrints();
$portfolio = array_values((new SiteClass())->getPortfolio());
$flaggedWorks = array_values(array_filter($portfolio, function ($work) {
    return !empty($work['on_homepage']);
}));

$printCards = array_slice(array_values(array_filter($prints, function ($print) {
    return !empty($print['on_homepage']);
})), 0, 4);
/* Flagged pieces win. If none are flagged, the portfolio still appears. */
$workShots = array_slice($flaggedWorks ?: $portfolio, 0, 4);
$serviceNames = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($settings['home_services'] ?? '')))));
if (!$serviceNames) {
    $serviceNames = ['Creative consultation', 'Creative research', 'Events coverage'];
}
$rollNames = $serviceNames;
if (count($serviceNames) > 1) {
    $rollNames[] = $serviceNames[0];
}
$heroLine = trim((string) ($settings['home_subtitle'] ?? ''));
if ($heroLine === '' || strcasecmp($heroLine, 'Documentary photographer based in Accra') === 0) {
    $heroLine = 'Photography, creative direction, film.';
}
$shopHref = BASE_URL . 'views/shop.php';
$servicesHref = BASE_URL . 'views/services.php';
$bookHref = BASE_URL . 'views/services.php#enquire';
$inquireHref = BASE_URL . 'views/services.php#custom';
$portfolioHref = BASE_URL . 'views/portfolio.php';

$isHome = true;
$pageTitle = '';
$crumbLabel = 'Home';
require __DIR__ . '/layout/header.php';
?>
<section class="home-hero" data-landing>
    <h1 class="visually-hidden"><?= e(ASK_SITE_NAME) ?></h1>
    <div class="landing-stage">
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
    <div class="home-hero-copy">
        <?php if ($heroLine !== ''): ?>
            <p class="home-hero-line"><?= e($heroLine) ?></p>
        <?php endif; ?>
        <div class="home-hero-actions">
            <a class="btn btn-primary" href="<?= e($shopHref) ?>">Shop prints</a>
            <a class="btn btn-hero-ghost" href="<?= e($bookHref) ?>">Book a session</a>
        </div>
    </div>
    <a class="home-scroll" href="#home-next">
        <span>Scroll</span>
        <span class="home-scroll-line" aria-hidden="true"></span>
    </a>
</section>

<?php
$trustSectionId = $trustedLogos ? 'home-next' : '';
require __DIR__ . '/partials/trusted_band.php';
?>

<section class="home-band"<?= $trustedLogos ? '' : ' id="home-next"' ?> aria-labelledby="shop-heading">
    <div class="wrap">
        <div class="home-band-head">
            <h2 id="shop-heading">Prints</h2>
            <a class="text-link" href="<?= e($shopHref) ?>">View all</a>
        </div>
        <?php if ($printCards): ?>
            <div class="home-print-row">
                <?php foreach ($printCards as $p): ?>
                    <a class="home-card" href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($p['slug']) ?>">
                        <span class="home-card-frame"><?= print_visual($p) ?></span>
                        <span class="home-card-meta">
                            <strong><?= e($p['title']) ?></strong>
                            <span><?= $p['from_price'] !== null && $p['from_price'] !== '' ? 'from ' . e(money($p['from_price'])) : 'Price on request' ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($rollNames): ?>
<?php if (count($serviceNames) > 1): ?>
<style>
@keyframes home-roll {
<?php
$steps = count($serviceNames);
$span = 100 / $steps;
for ($i = 0; $i < $steps; $i++) {
    $from = round($i * $span, 2);
    $hold = round($from + $span * 0.7, 2);
    $shift = $i * 1.15;
    echo $from . '%, ' . $hold . '% { transform: translateY(-' . $shift . 'em); }' . "\n";
}
echo '100% { transform: translateY(-' . ($steps * 1.15) . 'em); }' . "\n";
?>
}
</style>
<?php endif; ?>
<section class="home-invite" aria-labelledby="invite-heading">
    <div class="wrap home-invite-row">
        <div class="home-invite-lead">
            <h2 id="invite-heading"><a href="<?= e($servicesHref) ?>">Services</a></h2>
            <div class="home-roll">
                <div class="home-roll-track<?= count($serviceNames) < 2 ? ' is-still' : '' ?>"<?= count($serviceNames) > 1 ? ' style="animation-duration:' . (int) max(8, count($serviceNames) * 3) . 's"' : '' ?>>
                    <?php foreach ($rollNames as $name): ?>
                        <span><?= e($name) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="home-invite-actions">
            <a class="btn btn-primary" href="<?= e($bookHref) ?>">Book a session</a>
            <a class="btn btn-outline" href="<?= e($inquireHref) ?>">Inquire</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($workShots): ?>
<section class="home-work" aria-labelledby="work-heading">
    <div class="wrap">
        <div class="home-band-head">
            <h2 id="work-heading">Work</h2>
            <a class="text-link" href="<?= e($portfolioHref) ?>">See more of my work</a>
        </div>
        <div class="home-print-row">
            <?php foreach ($workShots as $work): ?>
                <a class="home-card" href="<?= e($portfolioHref . '#work-' . (int) $work['item_id']) ?>">
                    <span class="home-card-frame"><?= print_visual([
                        'image' => $work['image'] ?? '',
                        'title' => $work['title'],
                        'code' => '',
                        'print_id' => $work['item_id'],
                        'orientation' => $work['orientation'] ?: 'portrait',
                    ]) ?></span>
                    <span class="home-card-meta">
                        <strong><?= e($work['title']) ?></strong>
                        <span><?= e(implode(' · ', array_filter([$work['client'] ?? '', $work['year_made'] ?? '']))) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
