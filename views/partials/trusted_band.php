<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The moving row of client and press names under the homepage.
 *
 * Independent thought and direction:
 * - I asked what this row is called, then set how fast it moves. It was too fast, so I took time off it.
 * - The names are the studios and clients she has worked with. I stopped a version that placed those names on the photographs, and I sent back a version that had dropped one she wanted kept.
 */
$trustedLogos = $trustedLogos ?? [];
$creditsUrl = $creditsUrl ?? (BASE_URL . 'views/credits.php');
if (!$trustedLogos) {
    return;
}
?>
<section class="trust-section<?= !empty($trustOnPhoto) ? ' trust-on-photo' : '' ?>"<?= !empty($trustSectionId) ? ' id="' . e($trustSectionId) . '"' : '' ?> aria-label="Trusted and featured">
    <div class="wrap<?= !empty($trustOnPhoto) ? ' trust-band-bar' : '' ?>">
        <p class="trust-band-lead">Trusted &amp; featured by <strong>many</strong></p>
        <?php if (!empty($trustOnPhoto) && !empty($homeWork)) {
            echo $homeWork;
        } ?>
        <?php if (!empty($trustOnPhoto) && !empty($homeScroll)) {
            echo $homeScroll;
        } ?>
    </div>
    <div class="trust-marquee">
        <div class="trust-marquee-track">
            <?php for ($copy = 0; $copy < 2; $copy++): ?>
                <ul class="trust-band-logos" <?= $copy === 1 ? 'aria-hidden="true"' : '' ?>>
                    <?php foreach ($trustedLogos as $brandEntry): ?>
                        <?php
                        $brandFallback = $creditsUrl;
                        require __DIR__ . '/brand_mark.php';
                        ?>
                    <?php endforeach; ?>
                </ul>
            <?php endfor; ?>
        </div>
    </div>
</section>
