<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The booking list: enquiries and paid sessions.
 *
 * Independent thought and direction:
 * - A fixed-price booking is paid by the customer. An enquiry waits here until I send a price. I set that split.
 * - An admin account cannot create a booking from the public form. This list is the studio's side.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/ServiceClass.php';

require_admin();

$status = isset(BOOKING_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$bookings = (new ServiceClass())->listBookings($status);

$pageTitle = 'Service orders';
$adminActive = 'bookings';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Service orders</h1>

<form class="filter-bar" method="get">
    <select name="status" onchange="this.form.submit()">
        <option value="">All</option>
        <?php foreach (BOOKING_STATUSES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<div class="card">
    <?php if (!$bookings): ?><p class="muted">Nothing here yet.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>Ref</th><th>Received</th><th>Name</th><th>Service</th><th>Preferred date</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="booking_view.php?id=<?= (int) $b['booking_id'] ?>"><?= booking_number($b['booking_id']) ?></a></td>
                <td><?= ask_date($b['created_at']) ?></td>
                <td><?= e($b['name']) ?><br><span class="muted"><?= e($b['email']) ?></span></td>
                <td><?= e($b['service_name']) ?></td>
                <td><?= $b['preferred_date'] ? ask_date($b['preferred_date']) : '-' ?></td>
                <td><?= $b['amount'] !== null ? money($b['amount']) : '-' ?></td>
                <td><span class="status b-<?= e($b['status']) ?>"><?= e(booking_status_label($b['status'], $b['payment_link_sent_at'] ?? null)) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
