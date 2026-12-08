<?php
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Shipping and returns';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Shipping and returns', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <h1>Shipping and returns</h1>
</section>
<section class="wrap policy-copy">
    <p>Physical prints are delivered in Ghana, to the city and address you enter at checkout. Presets and softcopy files are downloads. They are not posted.</p>

    <h2>Prints</h2>
    <p>After Paystack confirms payment, the studio prints the size and medium you chose. The order page shows the stage: paid, printing, quality check, packed, then out for delivery. Delivery uses the phone number on the order if the courier needs it.</p>

    <h2>Downloads</h2>
    <p>A preset or a softcopy is available from your account after payment. A softcopy follows the personal-use licence on the terms page. Once the file has been downloaded, it cannot be returned.</p>

    <h2>If a print is wrong</h2>
    <p>If a print arrives damaged, or it is not the size you ordered, email <a href="mailto:<?= e(ASK_CONTACT_EMAIL) ?>"><?= e(ASK_CONTACT_EMAIL) ?></a> with the order number and a photograph of the problem. The studio will replace that print or refund it. A change of mind on a print that matches the order is not a return.</p>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
