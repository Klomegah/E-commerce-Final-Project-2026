<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare privacy page for this studio's account, order, and payment data.
 *
 * Independent thought and direction:
 * - CrownCare had a privacy page. I kept one, and payment card numbers are named as staying on Paystack.
 * - Deleting an account, and turning marketing emails on or off, are in here too, because those choices are on the account page.
 */
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Privacy';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Privacy', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Privacy</h1>
</section>
<section class="wrap policy-copy">
    <p><?= e(ASK_SITE_NAME) ?> keeps the details needed to take an order, send a print, or book a sitting. We do not sell those details.</p>

    <h2>What we collect</h2>
    <p>An account stores your name, email and phone. Checkout also stores the city and address you give for delivery, and the items you bought. A booking stores the service, the time, and the note you write. If you sign in with Google, we receive the name and email address Google shares for that sign-in.</p>

    <h2>Payment</h2>
    <p>Paystack processes the payment. This site does not store your card number. Paystack receives the amount and the reference for the order.</p>

    <h2>How it is used</h2>
    <p>We use the details to make and deliver the order, to send the download, and to reply about a sitting. Messages about an order or a booking go to the email you gave.</p>

    <h2>How long it is kept</h2>
    <p>Order and booking records stay so we can fulfil them and answer a question about them. You can ask us to delete an account from the account settings page. A paid order may be kept as a sales record after the account is deleted.</p>

    <h2>Contact</h2>
    <p>Write to <button type="button" class="copy-email" data-copy="<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></button> if you want a copy of what we hold, or if something is wrong.</p>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
