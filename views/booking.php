<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The public calendar for one service: one date, then the open times.
 *
 * Independent thought and direction:
 * - I removed the browser date field. The customer picks a day the admin has actually opened.
 * - One day, one list of times. I rejected the version that copied one set of times onto every selected date.
 * - I checked this page after admin saves never appeared, and again when the calendar had become too small.
 */
/* Booking detail. Customers open from My account; guests from email payment links land on pay.php. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/../controllers/BookingController.php';

if (is_admin()) {
    redirect(BASE_URL . 'views/admin/booking_view.php?id=' . (int) ($_GET['id'] ?? 0));
}

$services = new ServiceClass();
$b = $services->getForViewer((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''), get_customer_id());
if (!$b) {
    ask_not_found();
}

$paid = in_array($b['status'], ['paid', 'confirmed', 'completed'], true);
$canPay = $b['status'] === 'awaiting_payment' && (float) $b['amount'] > 0;
$when = $b['slot_starts_at'] ?: $b['preferred_date'];

$pageTitle = booking_number($b['booking_id']);
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => is_logged_in() ? 'My account' : 'Services', 'url' => is_logged_in() ? BASE_URL . 'views/account.php' : BASE_URL . 'views/services.php'],
    ['label' => booking_number($b['booking_id']), 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <p class="label">Booking</p>
    <h1><?= booking_number($b['booking_id']) ?></h1>
    <p class="lede"><?= e($b['service_name']) ?></p>
</section>

<section class="wrap section-tight narrow">
    <div class="panel">
        <p><span class="label">Status</span> <strong><?= e(booking_status_label($b['status'], $b['payment_link_sent_at'] ?? null)) ?></strong></p>
        <?php if ($when): ?>
            <p><span class="label">Scheduled</span> <?= ask_datetime($when) ?></p>
        <?php endif; ?>
        <?php if ($b['amount'] !== null): ?>
            <p><span class="label">Amount</span> <span data-money-ghs="<?= money_ghs($b['amount']) ?>"><?= money($b['amount']) ?></span><?= $b['amount_note'] ? ' · ' . e($b['amount_note']) : '' ?></p>
        <?php endif; ?>
        <?php if ($b['paid_at']): ?>
            <p class="muted">Paid <?= ask_datetime($b['paid_at']) ?></p>
        <?php endif; ?>
        <?php if ($b['message']): ?>
            <p class="muted" style="margin-top:12px"><?= nl2br(e($b['message'])) ?></p>
        <?php endif; ?>

        <?php if ($canPay): ?>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-primary" href="<?= e((new BookingController())->paymentUrl($b)) ?>">Pay now</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/account.php">Back to account</a>
            </div>
        <?php elseif ($paid): ?>
            <div class="cta-pair" style="margin-top:20px">
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/account.php">Back to account</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>views/services.php">Services</a>
            </div>
        <?php else: ?>
            <p style="margin-top:12px"><a class="text-link" href="<?= BASE_URL ?>views/account.php">← My account</a></p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
