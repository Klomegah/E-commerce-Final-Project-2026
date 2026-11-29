<?php
$trustedLogos = $trustedLogos ?? [];
$creditsUrl = $creditsUrl ?? (BASE_URL . 'views/credits.php');
if (!$trustedLogos) {
    return;
}
?>
<section class="trust-section" aria-label="Trusted and featured">
    <div class="wrap">
        <p class="trust-band-lead">Trusted &amp; featured by <strong>many</strong></p>
        <ul class="trust-band-logos">
            <?php foreach ($trustedLogos as $i => $brandEntry): ?>
                <?php if ($i > 0): ?><li class="trust-dash" aria-hidden="true">—</li><?php endif; ?>
                <?php
                $brandFallback = $creditsUrl;
                require __DIR__ . '/brand_mark.php';
                ?>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
