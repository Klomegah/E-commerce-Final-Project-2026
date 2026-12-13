<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The public header: the mark, the menu, the theme control, and the account and cart.
 *
 * Independent thought and direction:
 * - I asked for the links under the menu control, and for Shop to open into prints and presets.
 * - Sign-in is last in that list. Cart is not. I asked for that order.
 * - On the homepage and the portfolio the header sits on the photograph. I took that from 1nri.store and then kept our own mark.
 * - An admin does not see a cart here. I asked for that icon to be removed for the admin account.
 */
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
                <?php
                $activeCountry = ask_active_country();
                $activeCurrency = ask_currency_meta()['code'];
                $activeIso = ask_country_iso($activeCountry);
                $triggerPlace = $activeCountry === 'Other' ? 'INT' : $activeIso;
                ?>
                <form class="currency-picker" action="<?= BASE_URL ?>actions/currency_action.php" method="post" data-currency-form>
                    <?= ask_csrf_field() ?>
                    <input type="hidden" name="country" value="<?= e($activeCountry) ?>" data-currency-country>
                    <button
                        type="button"
                        class="currency-trigger"
                        data-currency-trigger
                        aria-haspopup="listbox"
                        aria-expanded="false"
                        aria-controls="ask-currency-menu"
                        title="Prices for <?= e($activeCountry) ?> (<?= e($activeCurrency) ?>)"
                    >
                        <span class="currency-trigger-flag" aria-hidden="true"><?= e(ask_country_flag($activeCountry)) ?></span>
                        <span class="currency-trigger-place"><?= e($triggerPlace) ?></span>
                        <span class="currency-trigger-sep" aria-hidden="true">/</span>
                        <span class="currency-trigger-code"><?= e($activeCurrency) ?></span>
                        <svg class="currency-trigger-caret" width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><path d="M2 3.5 5 7l3-3.5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
                    </button>
                    <div class="currency-menu" id="ask-currency-menu" data-currency-menu hidden role="listbox" aria-label="Currency for prices">
                        <p class="currency-menu-label">Shop currency</p>
                        <?php foreach (ask_countries() as $c): ?>
                            <?php
                            $code = ask_currency_for_country($c);
                            $isActive = $activeCountry === $c;
                            $rowName = $c === 'Other' ? 'International' : $c;
                            ?>
                            <button
                                type="button"
                                class="currency-option<?= $isActive ? ' is-active' : '' ?>"
                                role="option"
                                aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                                data-currency-option
                                data-country="<?= e($c) ?>"
                                data-currency="<?= e($code) ?>"
                                data-place="<?= e($c === 'Other' ? 'INT' : ask_country_iso($c)) ?>"
                            >
                                <span class="currency-option-flag" aria-hidden="true"><?= e(ask_country_flag($c)) ?></span>
                                <span class="currency-option-code"><?= e($code) ?></span>
                                <span class="currency-option-place"><?= e($rowName) ?></span>
                                <span class="currency-option-symbol"><?= e(ask_currency_glyph($code)) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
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
