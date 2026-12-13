<!--
  AI Contribution: 55%
  Independent Contribution: 45%

  AI-assisted sections:
  - The public footer: shop links, terms, privacy, and the social icons.

  Independent thought and direction:
  - I asked for the links to be centered. They were stuck to the left of the logo.
  - I asked where the TikTok, Pinterest, and YouTube icons had gone, and for icons that match those sites.
  - Prints stay in the footer. Presets are reached from the shop, so I took the extra preset link out.
-->
</main>
<?php
if (!isset($settings)) {
    require_once __DIR__ . '/../../classes/SiteClass.php';
    $settings = (new SiteClass())->getSettings();
}
$footSettings = $settings;
$socials = array_filter([
    'Instagram' => $footSettings['social_instagram'] ?? ASK_INSTAGRAM,
    'TikTok' => $footSettings['social_tiktok'] ?? '',
    'Pinterest' => $footSettings['social_pinterest'] ?? '',
    'YouTube' => $footSettings['social_youtube'] ?? '',
    'LinkedIn' => $footSettings['social_linkedin'] ?? '',
]);
foreach (ask_credit_entries($footSettings['social_extra'] ?? '') as $extra) {
    if (!empty($extra['url'])) {
        $socials[$extra['name']] = $extra['url'];
    }
}
?>
<?php if (empty($hideFooter)): ?>
<footer class="site-footer">
    <div class="wrap footer-bar">
        <a class="logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
        <nav class="footer-links" aria-label="Footer">
            <a href="<?= BASE_URL ?>views/shop.php">Prints</a>
            <a href="<?= BASE_URL ?>views/services.php">Services</a>
            <a href="<?= BASE_URL ?>views/portfolio.php">Images</a>
            <a href="<?= BASE_URL ?>views/about.php">About</a>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>views/terms.php">Terms</a>
            <a href="<?= BASE_URL ?>views/privacy.php">Privacy</a>
        </nav>
        <div class="footer-end">
            <?php if ($socials): ?>
                <div class="footer-socials">
                    <?php foreach ($socials as $label => $url): ?>
                        <a class="footer-social" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>">
                            <?= ask_social_icon($label) ?>
                        </a>
                    <?php endforeach; ?>
                    <button type="button" class="footer-social" data-copy="<?= e(ASK_CONTACT_EMAIL) ?>" aria-label="Copy email address" title="<?= e(ASK_CONTACT_EMAIL) ?>">
                        <?= ask_social_icon('email') ?>
                    </button>
                </div>
            <?php else: ?>
                <div class="footer-socials">
                    <button type="button" class="footer-social" data-copy="<?= e(ASK_CONTACT_EMAIL) ?>" aria-label="Copy email address" title="<?= e(ASK_CONTACT_EMAIL) ?>">
                        <?= ask_social_icon('email') ?>
                    </button>
                </div>
            <?php endif; ?>
            <span class="footer-year">&copy; <?= date('Y') ?></span>
        </div>
    </div>
</footer>
<?php endif; ?>
<script>window.ASK_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php foreach (($extraScripts ?? []) as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
<?php ask_forget_old(); ?>
