<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The AskPhotos mark used in the header and the footer.
 *
 * Independent thought and direction:
 * - The name on the mark is the studio's. I kept it when other words on the homepage were cut.
 * - On the homepage it sits on the photograph, not in a solid bar.
 */
$entry = is_array($brandEntry ?? null) ? $brandEntry : ['name' => (string) ($brandName ?? ''), 'url' => null];
$name = (string) ($entry['name'] ?? '');
$url = $entry['url'] ?? null;
$logo = $entry['logo_url'] ?? '';
$fallback = $brandFallback ?? (BASE_URL . 'views/credits.php');
$href = $url ?: $fallback;
$external = (bool) $url;
$slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)), '-');
if (!$logo) {
    $logoRel = 'assets/brands/' . $slug . '.svg';
    if (is_file(__DIR__ . '/../../' . $logoRel)) {
        $logo = asset_url($logoRel);
    }
}
$mono = $logo && (strpos((string) ($entry['image'] ?? ''), 'brand:') === 0 || strpos($logo, '/brands/') !== false);
?>
<li class="brand-mark brand-<?= e($slug) ?>" title="<?= e($name) ?>">
    <a class="brand-link" href="<?= e($href) ?>"<?= $external ? ' target="_blank" rel="noopener"' : '' ?>>
        <?php if ($logo): ?>
            <img class="brand-logo<?= $mono ? ' brand-logo-mono' : '' ?>" src="<?= e($logo) ?>" alt="<?= e($name) ?>" loading="lazy">
        <?php else: ?>
            <span class="brand-word"><?= e($name) ?></span>
        <?php endif; ?>
    </a>
</li>
