<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

block_admin_purchase();

$items = (new CartController())->getItems(get_customer_id());
if (!$items) {
    redirect(BASE_URL . 'views/cart.php');
}
$subtotal = array_sum(array_column($items, 'line_total'));
$hasSoftcopy = (bool) array_filter($items, static function ($i) {
    return ($i['medium'] ?? '') === 'softcopy';
});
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
                <label>Phone<input type="tel" name="phone" required placeholder="024 123 4567" value="<?= e(ask_old('phone', $me['customer_phone'] ?? '')) ?>"></label>
            </div>
            <div class="form-2">
                <label>Country
                    <select name="country" required>
                        <option value="">Select country</option>
                        <?php foreach (ask_countries() as $c): ?>
                            <option value="<?= e($c) ?>" <?= ask_old('country', $me['customer_country'] ?? 'Ghana') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>City / town<input name="city" required maxlength="100" placeholder="e.g. Accra" value="<?= e(ask_old('city')) ?>"></label>
            </div>
            <label>Address or landmark<textarea name="address" rows="3" required placeholder="House number, street, area, nearest landmark"><?= e(ask_old('address')) ?></textarea></label>
        </div>

        <aside class="panel summary">
            <h2 class="h3">Order summary</h2>
            <?php foreach ($items as $i): ?>
                <div class="summary-item">
                    <div class="summary-thumb"><?= print_visual(['image' => $i['image'], 'title' => $i['title'], 'code' => '', 'print_id' => $i['print_id'], 'orientation' => 'square']) ?></div>
                    <div><strong><?= e($i['title']) ?></strong> × <?= $i['qty'] ?><br><span class="muted"><?= e($i['variant_label']) ?> · <?= e($i['frame_label']) ?></span></div>
                    <span><?= money($i['line_total']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Total</span><span><?= money($subtotal) ?></span></div>
            <?php if ($hasSoftcopy): ?>
                <div class="story" style="margin:12px 0">
                    <p class="label">Softcopy licence</p>
                    <p class="muted" style="white-space:pre-wrap;font-size:13px"><?= e(ask_softcopy_license_text()) ?></p>
                    <label class="check"><input type="checkbox" name="license_agreed" value="1" required> I agree to the personal-use licence</label>
                </div>
            <?php endif; ?>
            <button class="btn btn-primary btn-block" type="submit">Pay with Paystack</button>
        </aside>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
