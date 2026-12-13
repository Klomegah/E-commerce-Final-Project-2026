<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare cart: lines, quantity, remove, and the total.
 *
 * Independent thought and direction:
 * - The CrownCare cart was repurposed and kept: add, change the quantity, remove. A line here is a size and a medium, not one price for the whole print.
 * - An admin does not get a cart. I asked for the cart icon to come off the admin header.
 * - From the shop, adding a print stays on the page. I asked for that so people can keep browsing.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (is_admin()) {
    $pageTitle = 'Your cart';
    $breadcrumbs = [
        ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
        ['label' => 'Shop', 'url' => BASE_URL . 'views/shop.php'],
        ['label' => 'Cart', 'url' => null],
    ];
    require __DIR__ . '/layout/header.php';
    ?>
    <section class="wrap page-head">
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <h1>Your cart</h1>
    </section>
    <section class="wrap section-tight">
        <div class="empty panel">
            <p>You are viewing the shop as admin. Admin accounts can't place orders.</p>
            <p>
                <a class="btn btn-primary" href="<?= BASE_URL ?>views/admin/index.php">Back to admin</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/shop.php">Back to the shop</a>
            </p>
        </div>
    </section>
    <?php
    require __DIR__ . '/layout/footer.php';
    return;
}

block_admin_purchase();

$cart = new CartController();
$items = $cart->getItems(get_customer_id());
$total = array_sum(array_column($items, 'line_total'));

$pageTitle = 'Your cart';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Shop', 'url' => BASE_URL . 'views/shop.php'],
    ['label' => 'Cart', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Your cart</h1>
</section>

<section class="wrap section-tight">
    <?php if (!$items): ?>
        <div class="empty panel">
            <p>Your cart is empty.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>views/shop.php">Browse prints</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="panel cart-lines">
                <?php foreach ($items as $i): ?>
                    <div class="cart-line">
                        <a href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($i['slug']) ?>" class="cart-thumb">
                            <?= print_visual(['image' => $i['image'], 'title' => $i['title'], 'code' => '', 'print_id' => $i['print_id'], 'orientation' => 'square']) ?>
                        </a>
                        <div class="cart-info">
                            <a class="cart-title" href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($i['slug']) ?>"><?= e($i['title']) ?></a>
                            <p class="muted"><?= e($i['variant_label']) ?> · <?= e($i['frame_label']) ?></p>
                            <p class="label"><?= e($i['code']) ?><?= $i['edition_type'] === 'limited' ? ' · Limited edition' : '' ?></p>
                        </div>
                        <form action="<?= BASE_URL ?>actions/cart_action.php" method="post" class="cart-qty" data-qty-form>
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="update">
                            <input type="hidden" name="variant_id" value="<?= $i['variant_id'] ?>">
                            <input type="hidden" name="frame" value="<?= e($i['frame']) ?>">
                            <div class="qty-stepper" data-qty-stepper>
                                <button type="button" data-qty-minus aria-label="Decrease quantity">−</button>
                                <input type="number" name="qty" value="<?= $i['qty'] ?>" min="1" class="qty-input" aria-label="Quantity">
                                <button type="button" data-qty-plus aria-label="Increase quantity">+</button>
                            </div>
                        </form>
                        <span class="cart-price" data-money-ghs="<?= money_ghs($i['line_total']) ?>" data-line-unit-ghs="<?= money_ghs($i['unit_price']) ?>"><?= money($i['line_total']) ?></span>
                        <form action="<?= BASE_URL ?>actions/cart_action.php" method="post" data-cart-remove>
                            <?= ask_csrf_field() ?>
                            <input type="hidden" name="op" value="remove">
                            <input type="hidden" name="variant_id" value="<?= $i['variant_id'] ?>">
                            <input type="hidden" name="frame" value="<?= e($i['frame']) ?>">
                            <button class="icon-bin" type="submit" aria-label="Remove <?= e($i['title']) ?>" title="Remove">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 14h10l1-14"/><path d="M10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <aside class="panel summary">
                <div class="summary-row total"><span>Subtotal</span><span data-cart-subtotal data-money-ghs="<?= money_ghs($total) ?>"><?= money($total) ?></span></div>
                <div class="cart-summary-links">
                    <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>views/checkout.php">Check out</a>
                    <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>views/shop.php">Continue shopping</a>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
