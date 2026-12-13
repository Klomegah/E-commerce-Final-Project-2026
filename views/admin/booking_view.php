<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - One booking: the note, the status, and the payment link.
 *
 * Independent thought and direction:
 * - I decided a quoted job is paid from a link. The admin types the agreed amount on this page and sends it.
 * - If the server cannot send the mail, the link stays on the page so it can be copied. I hit that when other mail was already failing.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

require_admin();

$b = (new ServiceClass())->getBooking((int) ($_GET['id'] ?? 0));
if (!$b) {
    ask_not_found();
}
$paid = in_array($b['status'], ['paid', 'confirmed', 'completed'], true);
$link = $b['status'] === 'awaiting_payment' ? (new BookingController())->paymentUrl($b) : '';
$manualStatuses = array_diff_key(BOOKING_STATUSES, ['paid' => 1, 'awaiting_payment' => 1]);

$pageTitle = booking_number($b['booking_id']);
$adminActive = 'bookings';
require __DIR__ . '/../layout/admin_header.php';
?>
<a href="bookings.php" class="muted">← Bookings</a>
<h1><?= booking_number($b['booking_id']) ?> <span class="status b-<?= e($b['status']) ?>"><?= e(booking_status_label($b['status'], $b['payment_link_sent_at'] ?? null)) ?></span></h1>

<div class="admin-cols">
    <section class="card">
        <h2><?= e($b['service_name']) ?></h2>
        <dl class="spec-list">
            <dt>From</dt><dd><?= e($b['name']) ?> · <a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a><?= $b['phone'] ? ' · ' . e($b['phone']) : '' ?></dd>
            <dt>Received</dt><dd><?= ask_datetime($b['created_at']) ?></dd>
            <dt>Preferred date</dt><dd><?= $b['preferred_date'] ? ask_date($b['preferred_date']) : 'Not given' ?></dd>
            <dt>Message</dt><dd><?= nl2br(e($b['message'] ?: '-')) ?></dd>
            <?php if ($b['amount'] !== null): ?><dt>Amount</dt><dd><?= money($b['amount']) ?><?= $b['amount_note'] ? ' - ' . e($b['amount_note']) : '' ?></dd><?php endif; ?>
            <?php if ($b['paid_at']): ?><dt>Paid</dt><dd><?= ask_datetime($b['paid_at']) ?></dd><?php endif; ?>
        </dl>
        <a class="btn btn-outline btn-sm" href="mailto:<?= e($b['email']) ?>?subject=<?= rawurlencode('Re: ' . $b['service_name'] . ' (' . booking_number($b['booking_id']) . ')') ?>">Reply by email</a>
    </section>

    <div class="stack">
        <?php if (!$paid): ?>
        <section class="card">
            <h2>Send payment link</h2>
            <form action="<?= BASE_URL ?>actions/admin_booking_action.php" method="post" novalidate class="form-stack"
                  data-confirm="Email the payment link to <?= e($b['email']) ?>?">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="send_link">
                <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                <label>Amount (GH₵)<input type="number" name="amount" step="0.01" min="1" required value="<?= e($b['amount']) ?>"></label>
                <label>Note<input name="amount_note" value="<?= e($b['amount_note']) ?>"></label>
                <button class="btn btn-primary btn-sm"><?= $link ? 'Update and resend link' : 'Send payment link' ?></button>
            </form>
            <?php if ($link): ?>
                <p class="label">Link sent <?= ask_datetime($b['payment_link_sent_at']) ?></p>
                <input class="copy-field" readonly value="<?= e($link) ?>" onclick="this.select()">
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="card">
            <h2>Status</h2>
            <form action="<?= BASE_URL ?>actions/admin_booking_action.php" method="post" novalidate class="form-stack">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="status">
                <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                <select name="status">
                    <?php foreach ($manualStatuses as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $b['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline btn-sm">Update</button>
            </form>
        </section>

        <section class="card">
            <h2>Internal notes</h2>
            <form action="<?= BASE_URL ?>actions/admin_booking_action.php" method="post" novalidate class="form-stack">
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="notes">
                <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                <textarea name="admin_notes" rows="4"><?= e($b['admin_notes']) ?></textarea>
                <button class="btn btn-outline btn-sm">Save notes</button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
