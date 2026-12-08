<?php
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
    <p>The shop sells photographic prints and preset files. Services are sittings and other commissioned work, booked from the services page. The price on the page is the price you pay, in Ghana cedis, unless a service is marked “Price on request”.</p>

    <h2>Payment</h2>
    <p>Prints and presets are paid through Paystack at checkout. A booking deposit, when a service asks for one, is paid the same way. An order stays unpaid until Paystack confirms it. Unpaid orders older than <?= (int) ASK_PENDING_ORDER_HOURS ?> hours can be cancelled when a new checkout starts.</p>

    <h2>Prints</h2>
    <p>A physical print is made for the size and medium you choose and sent to the address you give at checkout. That address is in Ghana. A softcopy is a digital file under the personal-use licence below, not a file you may resell.</p>
    <p style="white-space:pre-wrap"><?= e(ask_softcopy_license_text()) ?></p>

    <h2>Presets</h2>
    <p>A preset is a download for the person who paid. You may use it on your own photographs. You may not resell the file or pass it on as your own product.</p>

    <h2>Sittings</h2>
    <p>A sitting is confirmed when the studio accepts the time you request. The services page states what a package includes. Commissioned work that is priced on request is agreed by email before you pay.</p>

    <h2>Questions</h2>
    <p>Write to <a href="mailto:<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></a>.</p>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
