<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare terms page and rewrote the sections for prints, presets, and services.
 *
 * Independent thought and direction:
 * - CrownCare had a terms page. I read this one against what the studio actually sells.
 * - I removed a section I could not explain. Presets stay. The studio sells prints and services, and presets are the paid download.
 * - I dropped a delivered-email promise. The customer already has the receipt because they paid.
 */
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Terms';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Terms', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Terms and conditions</h1>
</section>
<section class="wrap policy-copy">
    <p>These terms cover orders and bookings placed with <?= e(ASK_SITE_NAME) ?>, the studio of <?= e(ASK_OWNER_FULL) ?>, based in <?= e(ASK_LOCATION) ?>.</p>

    <h2>What you can buy</h2>
    <p>The shop sells photographic prints, preset files, and services. Services are booked from the services page. The price on the page is the price you pay, shown in the local currency for the country on your account. Studio list prices are set in Ghana cedis and converted for your country. A service marked “Price on request” is quoted separately.</p>

    <h2>Payment</h2>
    <p>Prints and presets are paid through Paystack at checkout. A booking deposit, when a service asks for one, is paid the same way. An order stays unpaid until Paystack confirms it. Unpaid orders older than <?= (int) ASK_PENDING_ORDER_HOURS ?> hours can be cancelled when a new checkout starts.</p>

    <h2>Prints</h2>
    <p>A physical print is made for the size and medium you choose and sent to the address you give at checkout. That address is in Ghana.</p>

    <h2>Presets</h2>
    <p>A preset is a download for the person who paid. You may use it on your own photographs. You may not resell the file or pass it on as your own product.</p>

    <h2>Services</h2>
    <p>Services come as fixed packages or custom work. Fixed packages list what is included and the price on the services page; a booking is confirmed when the studio accepts the time you request. Custom work is priced for the project because every brief is different. Creative consultation and similar custom packages may start with a short discovery call (often about twenty minutes at no charge); the fee and scope for the rest of the work are agreed before you pay.</p>

    <h2>Questions</h2>
    <p>Write to <button type="button" class="copy-email" data-copy="<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></button>.</p>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
