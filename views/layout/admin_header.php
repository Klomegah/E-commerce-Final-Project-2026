<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The admin rail and the link back to the live site.
 *
 * Independent thought and direction:
 * - From the admin pages I could not get back to the public site. I asked for that way back, without a second line saying the viewer is an admin.
 * - The rail uses the same black as the public site. A hover that turned the whole menu black was not usable, and I stopped it.
 * - The admin stays signed in. I kept sending this back while the session was ending the admin with everyone else.
 * - Storage sits in Overview, next to Dashboard, so the disk figure has its own tab.
 */
$adminActive = $adminActive ?? '';
$groups = [
    'Overview' => [
        'dashboard' => ['index.php', 'Dashboard'],
        'analytics' => ['analytics.php', 'Analytics'],
        'storage' => ['storage.php', 'Storage'],
    ],
    'Orders' => [
        'orders' => ['orders.php', 'Shop orders'],
        'bookings' => ['bookings.php', 'Service orders'],
    ],
    'Shop' => [
        'prints' => ['prints.php', 'Prints'],
        'sizes' => ['sizes.php', 'Sizes'],
        'mediums' => ['mediums.php', 'Mediums'],
        'presets' => ['presets.php', 'Presets'],
    ],
    'Services' => [
        'services' => ['services.php', 'Services'],
        'availability' => ['availability.php', 'Availability'],
    ],
    'Website' => [
        'site' => ['site.php', 'Home & About'],
        'credits' => ['credits.php', 'Credits'],
    ],
    'Portfolio' => [
        'portfolio' => ['portfolio.php', 'Images'],
        'now' => ['now.php', 'Narrating Our Waka (NOW)'],
        'behind' => ['behind.php', 'Behind The Image'],
        'exhibitions' => ['exhibitions.php', 'Exhibitions'],
        'awards' => ['awards.php', 'Awards'],
    ],
    'People' => [
        'customers' => ['customers.php', 'Customers'],
        'activity' => ['activity.php', 'Activity log'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E1E1E">
    <?php require __DIR__ . '/../partials/theme_boot.php'; ?>
    <meta name="csrf-token" content="<?= e(ask_csrf_token()) ?>">
    <title><?= e(($pageTitle ?? 'Admin') . ' - Admin') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/theme.css') ?>">
</head>
<body class="admin-body<?= !empty($bodyClass) ? ' ' . e($bodyClass) : '' ?>">
<aside class="admin-side" id="admin-side">
    <div class="admin-side-top">
        <a class="logo logo-light" href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
        <button type="button" class="admin-menu-btn" aria-controls="admin-side" aria-expanded="false" data-admin-toggle>Menu</button>
    </div>
    <div class="admin-drawer">
        <nav class="admin-nav">
            <?php foreach ($groups as $group => $links): ?>
                <details <?= isset($links[$adminActive]) || $group === 'Overview' ? 'open' : '' ?>>
                    <summary><?= e($group) ?></summary>
                    <?php foreach ($links as $key => [$href, $label]): ?>
                        <a href="<?= BASE_URL ?>views/admin/<?= $href ?>" class="<?= $adminActive === $key ? 'active' : '' ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </nav>
        <div class="admin-side-foot">
            <?php require __DIR__ . '/../partials/theme_toggle.php'; ?>
            <a href="<?= BASE_URL ?>index.php">View site</a>
            <a href="<?= BASE_URL ?>logout.php">Sign out</a>
        </div>
    </div>
</aside>
<div class="admin-main">
    <?= ask_notice_script() ?>
    <?php $askFieldErrors = ask_take_field_errors(); ?>
    <?php if ($askFieldErrors): ?>
        <script type="application/json" data-server-errors><?= json_encode($askFieldErrors, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>
