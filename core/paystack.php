<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare Paystack client: initialise, verify, and refund, and pass the currency on the charge.
 *
 * Independent thought and direction:
 * - paystack_is_configured, paystack_request, paystack_initialize, paystack_verify, and paystack_refund come from the CrownCare client. I repurposed them and kept them. The card details stay on Paystack's page.
 * - I configured the secret myself in paystack_config.php. It is not committed.
 * - Currency is an argument because I wanted the charge to follow the customer's country, not a single hard-coded cedi amount.
 */

/**
 * Minimal Paystack client. Card and mobile-money details are collected on
 * Paystack's hosted page and never touch this site.
 */
define('PAYSTACK_API_BASE', 'https://api.paystack.co');

function paystack_is_configured()
{
    if (!defined('PAYSTACK_SECRET_KEY') || PAYSTACK_SECRET_KEY === '') {
        return false;
    }
    if (strpos(PAYSTACK_SECRET_KEY, 'your_secret_key') !== false || strpos(PAYSTACK_SECRET_KEY, 'PASTE_HERE') !== false) {
        return false;
    }
    return strpos(PAYSTACK_SECRET_KEY, 'sk_test_') === 0 || strpos(PAYSTACK_SECRET_KEY, 'sk_live_') === 0;
}

function paystack_checkout_currency()
{
    $currency = strtoupper((string) (defined('PAYSTACK_CURRENCY') ? PAYSTACK_CURRENCY : 'GHS'));
    $catalog = function_exists('ask_currency_catalog') ? ask_currency_catalog() : ['GHS' => true];
    if (!isset($catalog[$currency])) {
        error_log('PAYSTACK_CURRENCY must be a supported currency code; using GHS.');
        return 'GHS';
    }
    return $currency;
}

function paystack_request($method, $path, $payload = null)
{
    if (!paystack_is_configured()) {
        error_log('Paystack keys are not configured (core/paystack_config.php).');
        return ['status' => false, 'message' => 'Online payment is not available right now. Please try again later.'];
    }

    $ch = curl_init(PAYSTACK_API_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
    }

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log('Paystack cURL error: ' . $curlError);
        return ['status' => false, 'message' => 'Could not reach Paystack. Please try again.'];
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        error_log('Paystack returned an invalid response: ' . $response);
        return ['status' => false, 'message' => 'Invalid response from Paystack.'];
    }

    return $data;
}

function paystack_initialize($email, $amount, $reference, $callbackUrl, $metadata = [], $currency = null)
{
    $currency = strtoupper((string) ($currency ?: (defined('PAYSTACK_CURRENCY') ? PAYSTACK_CURRENCY : 'GHS')));
    return paystack_request('POST', '/transaction/initialize', [
        'email' => $email,
        'amount' => $amount,
        'currency' => $currency,
        'reference' => $reference,
        'callback_url' => $callbackUrl,
        'metadata' => $metadata,
    ]);
}

function paystack_verify($reference)
{
    return paystack_request('GET', '/transaction/verify/' . rawurlencode($reference));
}

function paystack_refund($transactionReference, $amount = null)
{
    $payload = ['transaction' => $transactionReference];
    if ($amount !== null) {
        $payload['amount'] = (int) $amount;
    }
    return paystack_request('POST', '/refund', $payload);
}

/** Major units → Paystack minor units (pesewas/kobo/cents; XOF stays whole francs). */
function paystack_amount($amount, $currency = null)
{
    $meta = function_exists('ask_currency_meta')
        ? ask_currency_meta($currency)
        : ['paystack_factor' => 100];
    $factor = (int) ($meta['paystack_factor'] ?? 100);
    if ($factor < 1) {
        $factor = 100;
    }
    return (int) round((float) $amount * $factor);
}

/** ASK_ for print orders, ASKB_ for service bookings. */
function paystack_reference($prefix, $id)
{
    return $prefix . '_' . (int) $id . '_' . time() . '_' . bin2hex(random_bytes(4));
}
