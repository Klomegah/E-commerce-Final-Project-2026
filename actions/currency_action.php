<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Saves the chosen country on the session and, for a signed-in customer, on the account. Returns JSON for the header control.
 *
 * Independent thought and direction:
 * - The client said prices should follow the country. I checked 1nri.store for how a shop shows that, then decided the country list is the same list as sign-up, not a second list.
 * - I rejected a first version that copied that site too closely, and kept the country and currency symbols in our own header.
 */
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
