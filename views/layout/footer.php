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
    'LinkedIn' => $footSettings['social_linkedin'] ?? '',
]);
foreach (ask_credit_entries($footSettings['social_extra'] ?? '') as $extra) {
    if (!empty($extra['url'])) {
        $socials[$extra['name']] = $extra['url'];
    }
}
$socialSvg = [
    'Instagram' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>',
    'TikTok' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 3v10.2a3.8 3.8 0 1 1-2.6-3.6V6.2A6.2 6.2 0 0 0 14 7V3h3.2A5.8 5.8 0 0 0 21 8.8V12a8.8 8.8 0 0 1-3.8-1.1V17A6.8 6.8 0 1 1 8.2 10.4V13A4 4 0 1 0 12.8 17V3H14z"/></svg>',
    'Pinterest' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-3.5 19.4c-.1-.8-.2-2 .1-2.9.2-.8 1.4-5.8 1.4-5.8s-.3-.7-.3-1.7c0-1.6.9-2.8 2.1-2.8 1 0 1.5.7 1.5 1.6 0 1-.6 2.4-.9 3.7-.3 1.1.5 2 1.6 2 1.9 0 3.2-2.4 3.2-5.3 0-2.2-1.5-3.8-4.2-3.8-3 0-4.9 2.3-4.9 4.8 0 .9.3 1.8.7 2.3.1.1.1.2.1.3l-.3 1.1c0 .2-.1.2-.3.1-1.3-.5-2-2-2-3.3 0-2.7 2.3-6 6.7-6 3.6 0 6 2.6 6 5.7 0 3.9-2.2 6.8-5.4 6.8-1.1 0-2.1-.6-2.5-1.3l-.7 2.6c-.2.9-.9 2-1.3 2.7A10 10 0 1 0 12 2z"/></svg>',
    'LinkedIn' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.5 9.5H3.7V20h2.8V9.5zM5.1 4A1.6 1.6 0 1 0 5.1 7.2 1.6 1.6 0 0 0 5.1 4zM20.3 20h-2.8v-5.6c0-1.5-.5-2.5-1.8-2.5-1 0-1.5.7-1.8 1.3-.1.2-.1.6-.1.9V20H11V9.5h2.7v1.4c.4-.7 1.2-1.7 3-1.7 2.2 0 3.6 1.4 3.6 4.4V20z"/></svg>',
];
$fallbackIcon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>';
?>
<?php if (empty($hideFooter)): ?>
<footer class="site-footer">
    <div class="wrap footer-top">
        <div class="footer-cluster">
            <div class="footer-email">
                <p class="label">Email</p>
                <a href="mailto:<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></a>
            </div>
            <div class="footer-socials">
                <p class="label">Socials</p>
                <div class="footer-social-row">
                    <?php foreach ($socials as $label => $url): ?>
                        <a class="footer-social" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= $socialSvg[$label] ?? $fallbackIcon ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="wrap footer-base">
        <span>Based in <?= e(ASK_LOCATION) ?></span>
        <span>&copy; <?= date('Y') ?> <?= e(ASK_SITE_NAME) ?></span>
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
