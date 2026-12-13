<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare customer list.
 *
 * Independent thought and direction:
 * - The CrownCare admin customers page was repurposed and kept.
 * - I used it to find and delete the test account when the activation email never arrived.
 * - An account shows whether it has been activated, because I wanted that step before login.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/CustomerClass.php';

require_admin();
require_once __DIR__ . '/../../classes/SchemaClass.php';
(new SchemaClass())->ensureAll();
$customers = (new CustomerClass())->listCustomers();

$pageTitle = 'Customers';
$adminActive = 'customers';
require __DIR__ . '/../layout/admin_header.php';
?>
<h1>Customers</h1>
<div class="card">
    <?php if (!$customers): ?><p class="muted">No registered customers yet.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Country</th><th>Orders</th><th>Joined</th></tr></thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['customer_name']) ?></td>
                <td><?= e($c['customer_email']) ?></td>
                <td><?= e($c['customer_phone'] ?: '-') ?></td>
                <td><?= e($c['customer_country'] ?: '-') ?></td>
                <td><?= (int) $c['order_count'] ?></td>
                <td><?= ask_date($c['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
