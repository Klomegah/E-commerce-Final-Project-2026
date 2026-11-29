<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PresetController.php';

$reference = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
$res = $reference !== '' ? paystack_verify($reference) : [];
$presets = new PresetController();
$sale = !empty($res['status']) ? $presets->confirmPayment($reference, $res['data'] ?? []) : false;

if (!$sale) {
    $_SESSION['error'] = 'Your payment was not completed. You can try again.';
    redirect(BASE_URL . 'views/presets.php');
}

redirect($presets->downloadPageUrl($sale));
