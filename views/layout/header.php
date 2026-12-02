<?php
require_once __DIR__ . '/../../controllers/CartController.php';

$cartCount = is_admin() ? 0 : (new CartController())->getCount(get_customer_id());
$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' - ' . ASK_SITE_NAME
    : ASK_SITE_NAME . ' - Prints & Services';
$navActive = $navActive ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#000000">
    <?php require __DIR__ . '/../partials/theme_boot.php'; ?>
    <meta name="csrf-token" content="<?= e(ask_csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($docTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/store.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/theme.css') ?>">
    <?php foreach (($extraStyles ?? []) as $href): ?>
        <link rel="stylesheet" href="<?= e($href) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= !empty($isLanding) ? 'is-landing' : '' ?>" data-page-label="<?= e($crumbLabel ?? ($pageTitle ?? 'Page')) ?>">
<?php if (empty($isLanding)): ?>
<header class="site-header">
    <div class="wrap header-row">
        <a class="logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
        <nav class="main-nav" aria-label="Main">
            <a href="<?= BASE_URL ?>views/portfolio.php" class="<?= $navActive === 'portfolio' ? 'active' : '' ?>">Portfolio</a>
            <a href="<?= BASE_URL ?>views/shop.php" class="<?= $navActive === 'shop' ? 'active' : '' ?>">Shop</a>
            <a href="<?= BASE_URL ?>views/services.php" class="<?= $navActive === 'services' ? 'active' : '' ?>">Services</a>
            <a href="<?= BASE_URL ?>views/about.php" class="<?= $navActive === 'about' ? 'active' : '' ?>">About</a>
        </nav>
        <div class="header-icons">
            <?php require __DIR__ . '/../partials/theme_toggle.php'; ?>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>views/admin/index.php" class="label-link">Admin</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?><?= is_logged_in() ? 'views/account.php' : 'views/login.php' ?>" aria-label="<?= is_logged_in() ? 'My account' : 'Sign in' ?>" class="icon-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
                <a href="<?= BASE_URL ?>views/cart.php" aria-label="Cart" class="icon-btn cart-link">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                    <span class="cart-count" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= (int) $cartCount ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php endif; ?>

<?php foreach (['success', 'error'] as $type): ?>
    <?php if (!empty($_SESSION[$type])): ?>
        <div class="flash flash-<?= $type ?>" role="status"><div class="wrap"><?= e($_SESSION[$type]) ?></div></div>
        <?php unset($_SESSION[$type]); ?>
    <?php endif; ?>
<?php endforeach; ?>
<div class="toast" data-toast hidden></div>

<dialog class="cart-modal" data-cart-modal>
    <div class="cart-modal-panel">
        <div class="cart-modal-head">
            <p class="cart-modal-title"><span aria-hidden="true">✓</span> <span data-cart-modal-msg>Item added to your cart.</span></p>
            <button type="button" class="cart-modal-close" data-cart-modal-close aria-label="Close">×</button>
        </div>
        <div class="cart-modal-body">
            <img class="cart-modal-thumb" data-cart-modal-img alt="" hidden>
            <div class="cart-modal-meta">
                <strong data-cart-modal-title></strong>
                <p class="muted" data-cart-modal-variant></p>
            </div>
        </div>
        <div class="cart-modal-actions">
            <a class="btn btn-outline btn-block" data-cart-modal-view href="#">View cart</a>
            <a class="btn btn-primary btn-block" data-cart-modal-checkout href="#">Check out</a>
            <button type="button" class="text-link cart-modal-continue" data-cart-modal-continue>Continue shopping</button>
        </div>
    </div>
</dialog>

<main class="site-main">
