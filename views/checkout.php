<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare checkout: delivery fields, then the hand-off to Paystack.
 *
 * Independent thought and direction:
 * - The CrownCare checkout was repurposed and kept. You put in your name, email, phone and address, then you pay on Paystack, so the card details never land on this site.
 * - Country is on the form because I wanted the price to follow where the print is going. I used 1nri.store as the reference, then kept our own header.
 * - An admin cannot check out. I set that when the admin account could still reach this page.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

block_admin_purchase();

$items = (new CartController())->getItems(get_customer_id());
if (!$items) {
    redirect(BASE_URL . 'views/cart.php');
}
$subtotal = array_sum(array_column($items, 'line_total'));
$paymentCurrency = paystack_checkout_currency();
$paymentTotal = ask_convert_from_ghs($subtotal, $paymentCurrency);
$me = is_logged_in() ? (new CustomerController())->getById(get_customer_id()) : null;

$pageTitle = 'Checkout';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Cart', 'url' => BASE_URL . 'views/cart.php'],
    ['label' => 'Checkout', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Checkout</h1>
    <?php if (!is_logged_in()): ?>
        <p class="muted">Guest checkout · <a class="text-link" href="<?= BASE_URL ?>views/login.php">Sign in</a></p>
    <?php endif; ?>
</section>

<section class="wrap section-tight">
    <form class="cart-layout" action="<?= BASE_URL ?>actions/checkout_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <div class="panel form-stack">
            <h2 class="h3">Delivery details</h2>
            <label>Full name<input name="name" required value="<?= e(ask_old('name', $me['customer_name'] ?? '')) ?>"></label>
            <div class="form-2">
                <label>Email<input type="email" name="email" required value="<?= e(ask_old('email', $me['customer_email'] ?? '')) ?>"></label>
                <label>Phone<input type="tel" name="phone" required value="<?= e(ask_old('phone', $me['customer_phone'] ?? '')) ?>"></label>
            </div>
            <label>Country
                    <select name="country" required autocomplete="country-name">
                    <?php
                    $checkoutCountry = ask_old('country', $me['customer_country'] ?? ask_active_country());
                    foreach (ask_countries() as $c):
                    ?>
                        <option value="<?= e($c) ?>" <?= $checkoutCountry === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint" data-currency-hint>Delivery country. Shop prices stay in <?= e(ask_currency_meta()['label']) ?> (<?= e(ask_currency_meta()['code']) ?>) from your account country.</span>
            </label>
            <label>City / town<input name="city" required maxlength="100" placeholder="e.g. Accra" value="<?= e(ask_old('city')) ?>"></label>
            <label>Address or landmark<textarea name="address" rows="3" required placeholder="House number, street, area, nearest landmark"><?= e(ask_old('address')) ?></textarea></label>
        </div>

        <aside class="panel summary">
            <h2 class="h3">Order summary</h2>
            <?php foreach ($items as $i): ?>
                <div class="summary-item">
                    <div class="summary-thumb"><?= print_visual(['image' => $i['image'], 'title' => $i['title'], 'code' => '', 'print_id' => $i['print_id'], 'orientation' => 'square']) ?></div>
                    <div><strong><?= e($i['title']) ?></strong> × <?= $i['qty'] ?><br><span class="muted"><?= e($i['variant_label']) ?> · <?= e($i['frame_label']) ?></span></div>
                    <span data-money-ghs="<?= money_ghs($i['line_total']) ?>"><?= money($i['line_total']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Total</span><span data-money-ghs="<?= money_ghs($subtotal) ?>"><?= money($subtotal) ?></span></div>
            <p class="hint">Paystack charge: <?= e(money_fmt($paymentTotal, $paymentCurrency)) ?> (<?= e($paymentCurrency) ?>).</p>
            <button class="btn btn-primary btn-block" type="submit">Pay with Paystack</button>
        </aside>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
