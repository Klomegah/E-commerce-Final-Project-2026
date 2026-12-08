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
    <meta name="theme-color" content="#1E1E1E">
    <?php require __DIR__ . '/../partials/theme_boot.php'; ?>
    <meta name="csrf-token" content="<?= e(ask_csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <meta name="ask-currency" content="<?= e(json_encode(ask_currency_js_config(), JSON_UNESCAPED_UNICODE)) ?>">
    <title><?= e($docTitle) ?></title>
    <?php if (!empty($loadMoments)): ?>
        <meta name="site-kind" content="other">
        <meta name="page-type" content="service">
        <script>document.documentElement.classList.add('mo-js');setTimeout(function(){document.documentElement.classList.add('mo-safe');},2500)</script>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/site.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/theme.css') ?>">
    <?php foreach (($extraStyles ?? []) as $href): ?>
        <link rel="stylesheet" href="<?= e($href) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= e(trim((!empty($isHome) ? 'is-home' : '') . (!empty($isLanding) ? ' is-landing' : '') . (!empty($bodyClass) ? ' ' . $bodyClass : ''))) ?>" data-page-label="<?= e($crumbLabel ?? ($pageTitle ?? 'Page')) ?>">
<?php if (empty($isLanding)): ?>
<a class="skip-link" href="#content">Skip to content</a>
<header class="site-header">
    <div class="wrap header-bar">
        <a class="logo" href="<?= BASE_URL ?>index.php">Ask<span>Photos</span></a>
        <?php require __DIR__ . '/../partials/site_nav.php'; ?>
        <div class="header-icons">
            <?php require __DIR__ . '/../partials/theme_toggle.php'; ?>
            <?php if (is_admin()): ?>
                <a class="nav-link" href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
            <?php else: ?>
                <form class="currency-picker" action="<?= BASE_URL ?>actions/currency_action.php" method="post" data-currency-form>
                    <?= ask_csrf_field() ?>
                    <label class="visually-hidden" for="ask-currency-country">Country for prices</label>
                    <select id="ask-currency-country" name="country" data-currency-country aria-label="Country for prices">
                        <?php foreach (ask_countries() as $c): ?>
                            <option value="<?= e($c) ?>" <?= ask_active_country() === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="currency-code" aria-hidden="true"><?= e(ask_currency_meta()['code']) ?></span>
                </form>
                <a href="<?= BASE_URL ?><?= is_logged_in() ? 'views/account.php' : 'views/login.php' ?>" aria-label="<?= is_logged_in() ? 'My account' : 'Sign in' ?>" class="icon-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
            <?php endif; ?>
            <?php if (!is_admin()): ?>
            <a href="<?= BASE_URL ?>views/cart.php" aria-label="Cart" class="icon-btn cart-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                <span class="cart-count" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= (int) $cartCount ?></span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php endif; ?>

<?= ask_notice_script() ?>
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

<main class="site-main" id="content">
