<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The private booking link: the agreed amount, then Paystack.
 *
 * Independent thought and direction:
 * - I was unsure whether a quoted job is paid on the spot or from a link. I decided the admin sends this link after typing the amount.
 * - A fixed-price service does not use this page. That one pays from the booking form.
 */
/* Payment page for a service, opened from the link Cianeh emails. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ServiceClass.php';

if (is_admin()) {
    redirect(BASE_URL . 'views/admin/booking_view.php?id=' . (int) ($_GET['id'] ?? 0));
}

$booking = (new ServiceClass())->getBookingByToken((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''));
if (!$booking) {
    ask_not_found();
}
$paid = in_array($booking['status'], ['paid', 'confirmed', 'completed'], true);
$paymentCurrency = paystack_checkout_currency();
$paymentAmount = ask_convert_from_ghs((float) $booking['amount'], $paymentCurrency);

$pageTitle = 'Payment - ' . $booking['service_name'];
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Services', 'url' => BASE_URL . 'views/services.php'],
    ['label' => booking_number($booking['booking_id']), 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <div class="panel">
        <p class="label"><?= booking_number($booking['booking_id']) ?></p>
        <h1 class="h2"><?= e($booking['service_name']) ?></h1>
        <p class="muted">For <?= e($booking['name']) ?><?= $booking['preferred_date'] ? ' · ' . ask_date($booking['preferred_date']) : '' ?></p>

        <?php if ($paid): ?>
            <p class="badge">Paid <?= ask_date($booking['paid_at']) ?></p>
            <p>Thank you. <?= e(ASK_OWNER_NAME) ?> will be in touch to confirm the details.</p>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-primary" href="<?= BASE_URL ?>views/services.php">Back to services</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>index.php">Home</a>
            </div>
            <?php if (is_logged_in()): ?>
                <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/account.php">View my account</a></p>
            <?php endif; ?>
        <?php elseif ($booking['status'] === 'awaiting_payment' && $booking['amount'] > 0): ?>
            <?php if ($booking['amount_note']): ?><p><?= e($booking['amount_note']) ?></p><?php endif; ?>
            <p class="price" data-money-ghs="<?= money_ghs($booking['amount']) ?>"><?= money($booking['amount']) ?></p>
            <p class="hint">Paystack charge: <?= e(money_fmt($paymentAmount, $paymentCurrency)) ?> (<?= e($paymentCurrency) ?>).</p>
            <form action="<?= BASE_URL ?>actions/pay_booking_action.php" method="post">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $booking['booking_id'] ?>">
                <input type="hidden" name="token" value="<?= e($booking['access_token']) ?>">
                <button class="btn btn-primary btn-block" type="submit">Pay with Paystack</button>
            </form>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/services.php">Back to services</a>
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>views/account.php">My account</a>
                <?php else: ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>index.php">Home</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p>This booking isn't ready for payment yet. <?= e(ASK_OWNER_NAME) ?> will send a link once the details are agreed.</p>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/services.php">Back to services</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>index.php">Home</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
