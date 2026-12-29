<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Full-bleed photograph sequence, the header sitting on the picture, the service row, and the client names.
 *
 * Independent thought and direction:
 * - The first screen is her photographs, edge to edge. I rejected the version with extra sentences, including "photographs and prints in Ghana."
 * - The header sits on the picture. I took that from 1nri.store and then rejected a header that copied that site.
 * - I asked for a sign that the page continues, and I moved "see more of my work" until it was obvious.
 * - On a phone those two lines dropped apart. They stay on one line, with the work link in the right corner.
 * - The service row on this page had to be larger. Client names stay, including ones I told you not to remove.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/CreditClass.php';
require_once __DIR__ . '/../classes/NowClass.php';

$settings = (new SiteClass())->getSettings();
$creditModel = new CreditClass();
$creditModel->seedFromSettings($settings);
$trustedLogos = array_map('credit_to_brand_entry', array_merge(
    $creditModel->getByKind('press', true, true),
    $creditModel->getByKind('client', true, true)
));
$creditsUrl = BASE_URL . 'views/credits.php';
$slides = ask_home_slide_frames($settings);
$prints = (new PrintClass())->getShopPrints();

/* Homepage shows up to four prints she marked; skip ones with no photo. */
$printCards = array_slice(array_values(array_filter($prints, function ($print) {
    return !empty($print['on_homepage']) && !empty($print['image']);
})), 0, 4);
$serviceNames = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($settings['home_services'] ?? '')))));
if (!$serviceNames) {
    $serviceNames = ['Creative consultation', 'Creative research', 'Events coverage'];
}
$rollNames = $serviceNames;
if (count($serviceNames) > 1) {
    $rollNames[] = $serviceNames[0];
}
$shopHref = BASE_URL . 'views/shop.php';
$imagesHref = BASE_URL . 'views/portfolio.php';
$aboutHref = BASE_URL . 'views/about.php';
$servicesHref = BASE_URL . 'views/services.php';
$bookHref = BASE_URL . 'views/services.php#enquire';
$inquireHref = BASE_URL . 'views/services.php#custom';
$aboutTitle = trim((string) ($settings['about_title'] ?? ''));
$aboutBody = trim((string) ($settings['about_body'] ?? ''));
$aboutLead = '';
if ($aboutBody !== '') {
    $aboutParts = preg_split("/\r\n\r\n|\n\n|\r\r/", $aboutBody);
    $aboutLead = trim((string) ($aboutParts[0] ?? ''));
}
$nowHref = BASE_URL . 'views/now.php';
$homeFilms = [];
$activeFilms = [];
foreach ((new NowClass())->getAll() as $film) {
    if (empty($film['is_active']) || now_film_href($film['youtube_url'] ?? '') === '') {
        continue;
    }
    $activeFilms[] = $film;
    if (!empty($film['on_homepage'])) {
        $homeFilms[] = $film;
    }
}
/* Two-up on the home band; fill from active films when only one is marked. */
if (count($homeFilms) < 2) {
    foreach ($activeFilms as $film) {
        if (count($homeFilms) >= 2) {
            break;
        }
        $seen = false;
        foreach ($homeFilms as $picked) {
            if ((int) ($picked['film_id'] ?? 0) === (int) ($film['film_id'] ?? 0)) {
                $seen = true;
                break;
            }
        }
        if (!$seen) {
            $homeFilms[] = $film;
        }
    }
}
$homeFilms = array_slice($homeFilms, 0, 2);

$isHome = true;
$pageTitle = '';
$crumbLabel = 'Home';
require __DIR__ . '/layout/header.php';
?>
<section class="home-hero" data-landing>
    <h1 class="visually-hidden"><?= e(ASK_SITE_NAME) ?></h1>
    <div class="landing-stage">
        <?php if ($slides): ?>
            <?php foreach ($slides as $i => $slide): ?>
                <img class="landing-slide<?= $i === 0 ? ' is-active' : '' ?>"
                     src="<?= e(print_image_url($slide['file'])) ?>"
                     alt=""
                     style="object-position: <?= (int) $slide['x'] ?>% <?= (int) $slide['y'] ?>%"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="landing-slide is-active landing-fallback"></div>
        <?php endif; ?>
    </div>
    <?php
    $trustOnPhoto = true;
    $homeWork = '<a class="home-hero-cue" href="' . e($imagesHref) . '">See more of my work</a>';
    require __DIR__ . '/partials/trusted_band.php';
    if (!$trustedLogos) {
        echo '<div class="home-hero-foot"><div class="wrap trust-band-bar"><span></span>' . $homeWork . '</div></div>';
    }
    ?>
    <a class="home-scroll" href="#home-next">
        <span class="home-scroll-label">Keep scrolling</span>
        <svg class="home-scroll-mark" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
    </a>
</section>

<?php if ($aboutLead !== ''): ?>
<section class="home-note" id="home-next" aria-labelledby="note-heading">
    <div class="wrap home-note-row">
        <h2 id="note-heading"><?= e($aboutTitle !== '' ? $aboutTitle : ASK_OWNER_NAME) ?></h2>
        <div class="home-note-copy">
            <p><?= e($aboutLead) ?></p>
            <a class="text-link" href="<?= e($aboutHref) ?>">About</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="home-band"<?= $aboutLead === '' ? ' id="home-next"' : '' ?> aria-labelledby="shop-heading">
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
                            <?php if ($p['from_price'] !== null && $p['from_price'] !== ''): ?>
                                <span>from <span data-money-ghs="<?= money_ghs($p['from_price']) ?>"><?= money($p['from_price']) ?></span></span>
                            <?php else: ?>
                                <span>Price on request</span>
                            <?php endif; ?>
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
            <a class="btn btn-outline" href="<?= e($inquireHref) ?>">Enquire</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($homeFilms): ?>
<section class="home-film" aria-labelledby="film-heading">
    <div class="wrap">
        <div class="home-band-head">
            <h2 id="film-heading">Narrating Our Waka <span class="now-mark">(NOW)</span></h2>
            <a class="text-link" href="<?= e($nowHref) ?>">All films</a>
        </div>
        <ul class="home-film-grid<?= count($homeFilms) === 1 ? ' is-solo' : '' ?>">
            <?php foreach ($homeFilms as $homeFilm):
                $watch = now_film_href($homeFilm['youtube_url']);
                $player = now_player($homeFilm['youtube_url']);
                $shape = $player['shape'] === 'wide' ? '' : ' is-' . $player['shape'];
            ?>
                <li class="home-film-card">
                    <div class="now-player<?= e($shape) ?>">
                        <?php if ($player['type'] === 'iframe'): ?>
                            <iframe
                                src="<?= e($player['src']) ?>"
                                title="<?= e($homeFilm['title']) ?>"
                                loading="lazy"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allowfullscreen
                            ></iframe>
                        <?php elseif ($player['type'] === 'video'): ?>
                            <video src="<?= e($player['src']) ?>" controls playsinline preload="metadata" title="<?= e($homeFilm['title']) ?>"></video>
                        <?php else: ?>
                            <a class="now-open" href="<?= e($watch) ?>" target="_blank" rel="noopener">Watch</a>
                        <?php endif; ?>
                    </div>
                    <p class="home-film-title"><?= e($homeFilm['title']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
