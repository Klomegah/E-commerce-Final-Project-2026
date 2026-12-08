<?php
require_once __DIR__ . '/../core/core.php';

$country = trim((string) ($_POST['country'] ?? $_GET['country'] ?? ''));
if ($country === '' || !in_array($country, ask_countries(), true)) {
    if (ask_is_ajax()) {
        ask_json(['ok' => false, 'message' => 'Please choose a country.'], 422);
    }
    $_SESSION['error'] = 'Please choose a country.';
    redirect(ask_back_url(BASE_URL . 'index.php'));
}

ask_set_currency_from_country($country);

if (is_customer()) {
    require_once __DIR__ . '/../classes/CustomerClass.php';
    require_once __DIR__ . '/../controllers/CustomerController.php';
    $me = (new CustomerController())->getById(get_customer_id());
    if ($me) {
        (new CustomerClass())->updateProfile(
            (int) $me['customer_id'],
            $me['customer_name'],
            $me['customer_phone'] ?? '',
            $country
        );
    }
}

$label = ask_currency_meta()['label'];
$next = ask_back_url(BASE_URL . 'index.php');
if (ask_is_ajax()) {
    ask_json([
        'ok' => true,
        'message' => 'Prices now show in ' . $label . '.',
        'redirect' => $next,
        'currency' => ask_currency_js_config(),
    ]);
}
$_SESSION['success'] = 'Prices now show in ' . $label . '.';
redirect($next);
