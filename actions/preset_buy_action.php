<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Name and email check, then the Paystack URL for that preset. An admin is blocked.
 *
 * Independent thought and direction:
 * - Presets are bought from the shop, not from a separate softcopy product. I removed softcopy and kept presets.
 * - The download goes to the email they type, because I wanted a receipt and a link rather than a file sitting in the order.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PresetClass.php';
require_once __DIR__ . '/../controllers/PresetController.php';

block_admin_purchase();

$preset = (new PresetClass())->getById((int) ($_POST['preset_id'] ?? 0));
if (!$preset || !$preset['is_active']) {
    ask_form_error('That preset is no longer available.', [], BASE_URL . 'views/presets.php');
}
$back = BASE_URL . 'views/preset.php?slug=' . rawurlencode($preset['slug']);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$errors = [];
if (mb_strlen($name) < 2) {
    $errors['name'] = 'Please enter your name.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email so we can send your download link.';
}
if ($errors) {
    ask_form_error('', $errors, $back);
}

[$url, $error] = (new PresetController())->buy($preset, $name, $email, get_customer_id());
if ($url === '') {
    ask_form_error($error, [], $back);
}
ask_form_success($url);
