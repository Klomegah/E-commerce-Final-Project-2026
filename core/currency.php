<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Maps a country to a currency, converts an amount from cedis, and formats it for the page.
 *
 * Independent thought and direction:
 * - The client said prices should follow the country. I used 1nri.store as the reference, then rejected a header that copied that site.
 * - The country list is the same list as sign-up. I did not want a second, shorter list.
 * - Paystack is still charged in the currency this file selects. The verify rule itself stays the CrownCare one.
 */

/**
 * Country-based display and checkout currency.
 * Catalog prices stay in GHS; every signup country maps to a real local currency.
 */

/** Studio base currency — admin prices are always entered in GHS. */
const ASK_BASE_CURRENCY = 'GHS';

/**
 * Supported shop currencies. paystack_factor is the minor-unit multiplier
 * (100 for most; 1 for zero-decimal XOF).
 */
function ask_currency_catalog()
{
    return [
        'GHS' => ['code' => 'GHS', 'symbol' => 'GH₵', 'label' => 'Ghana cedi', 'locale' => 'en-GH', 'decimals' => 2, 'paystack_factor' => 100],
        'NGN' => ['code' => 'NGN', 'symbol' => '₦', 'label' => 'Nigerian naira', 'locale' => 'en-NG', 'decimals' => 2, 'paystack_factor' => 100],
        'XOF' => ['code' => 'XOF', 'symbol' => 'CFA', 'label' => 'West African CFA franc', 'locale' => 'fr-TG', 'decimals' => 0, 'paystack_factor' => 1],
        'KES' => ['code' => 'KES', 'symbol' => 'KSh', 'label' => 'Kenyan shilling', 'locale' => 'en-KE', 'decimals' => 2, 'paystack_factor' => 100],
        'ZAR' => ['code' => 'ZAR', 'symbol' => 'R', 'label' => 'South African rand', 'locale' => 'en-ZA', 'decimals' => 2, 'paystack_factor' => 100],
        'USD' => ['code' => 'USD', 'symbol' => '$', 'label' => 'US dollar', 'locale' => 'en-US', 'decimals' => 2, 'paystack_factor' => 100],
        'CAD' => ['code' => 'CAD', 'symbol' => 'CA$', 'label' => 'Canadian dollar', 'locale' => 'en-CA', 'decimals' => 2, 'paystack_factor' => 100],
        'GBP' => ['code' => 'GBP', 'symbol' => '£', 'label' => 'British pound', 'locale' => 'en-GB', 'decimals' => 2, 'paystack_factor' => 100],
        'EUR' => ['code' => 'EUR', 'symbol' => '€', 'label' => 'Euro', 'locale' => 'en-IE', 'decimals' => 2, 'paystack_factor' => 100],
        'AUD' => ['code' => 'AUD', 'symbol' => 'A$', 'label' => 'Australian dollar', 'locale' => 'en-AU', 'decimals' => 2, 'paystack_factor' => 100],
        'NZD' => ['code' => 'NZD', 'symbol' => 'NZ$', 'label' => 'New Zealand dollar', 'locale' => 'en-NZ', 'decimals' => 2, 'paystack_factor' => 100],
        'INR' => ['code' => 'INR', 'symbol' => '₹', 'label' => 'Indian rupee', 'locale' => 'en-IN', 'decimals' => 2, 'paystack_factor' => 100],
        'AED' => ['code' => 'AED', 'symbol' => 'AED', 'label' => 'UAE dirham', 'locale' => 'en-AE', 'decimals' => 2, 'paystack_factor' => 100],
        'BRL' => ['code' => 'BRL', 'symbol' => 'R$', 'label' => 'Brazilian real', 'locale' => 'pt-BR', 'decimals' => 2, 'paystack_factor' => 100],
        'MXN' => ['code' => 'MXN', 'symbol' => 'MX$', 'label' => 'Mexican peso', 'locale' => 'es-MX', 'decimals' => 2, 'paystack_factor' => 100],
    ];
}

/**
 * How many units of each currency equal 1 GHS.
 * Adjust these when the market moves; admin still prices everything in cedis.
 */
function ask_fx_from_ghs()
{
    if (defined('ASK_FX_FROM_GHS') && is_array(ASK_FX_FROM_GHS)) {
        return ASK_FX_FROM_GHS;
    }
    return [
        'GHS' => 1.0,
        'NGN' => 110.0,
        'XOF' => 48.0,
        'KES' => 10.5,
        'ZAR' => 1.45,
        'USD' => 0.08,
        'CAD' => 0.11,
        'GBP' => 0.06,
        'EUR' => 0.07,
        'AUD' => 0.12,
        'NZD' => 0.13,
        'INR' => 6.7,
        'AED' => 0.29,
        'BRL' => 0.45,
        'MXN' => 1.45,
    ];
}

/**
 * Every country on the signup list → its local currency.
 * Keep this in sync with ask_countries().
 */
function ask_country_currency_map()
{
    return [
        'Ghana' => 'GHS',
        'Nigeria' => 'NGN',
        'Togo' => 'XOF',
        'Kenya' => 'KES',
        'South Africa' => 'ZAR',
        'United Kingdom' => 'GBP',
        'United States' => 'USD',
        'Canada' => 'CAD',
        'Germany' => 'EUR',
        'France' => 'EUR',
        'Netherlands' => 'EUR',
        'Belgium' => 'EUR',
        'Italy' => 'EUR',
        'Spain' => 'EUR',
        'Portugal' => 'EUR',
        'Ireland' => 'EUR',
        'Australia' => 'AUD',
        'New Zealand' => 'NZD',
        'India' => 'INR',
        'United Arab Emirates' => 'AED',
        'Brazil' => 'BRL',
        'Mexico' => 'MXN',
        'Other' => 'USD',
    ];
}

/** Country name → ISO currency code. */
function ask_currency_for_country($country)
{
    $country = trim((string) $country);
    $map = ask_country_currency_map();
    $code = $map[$country] ?? 'USD';
    return isset(ask_currency_catalog()[$code]) ? $code : ASK_BASE_CURRENCY;
}

function ask_currency_meta($code = null)
{
    $code = strtoupper((string) ($code ?: ask_active_currency()));
    $catalog = ask_currency_catalog();
    return $catalog[$code] ?? $catalog[ASK_BASE_CURRENCY];
}

function ask_active_currency()
{
    if (function_exists('is_admin') && is_admin()) {
        return ASK_BASE_CURRENCY;
    }
    $code = strtoupper((string) ($_SESSION['currency'] ?? ''));
    if ($code !== '' && isset(ask_currency_catalog()[$code])) {
        return $code;
    }
    return ASK_BASE_CURRENCY;
}

function ask_active_country()
{
    $country = trim((string) ($_SESSION['display_country'] ?? ''));
    if ($country !== '' && in_array($country, ask_countries(), true)) {
        return $country;
    }
    return 'Ghana';
}

/** ISO 3166-1 alpha-2 for shop countries (flags + compact trigger). */
function ask_country_iso($country = null)
{
    $country = trim((string) ($country ?: ask_active_country()));
    $map = [
        'Ghana' => 'GH',
        'Nigeria' => 'NG',
        'Togo' => 'TG',
        'Kenya' => 'KE',
        'South Africa' => 'ZA',
        'United Kingdom' => 'GB',
        'United States' => 'US',
        'Canada' => 'CA',
        'Germany' => 'DE',
        'France' => 'FR',
        'Netherlands' => 'NL',
        'Belgium' => 'BE',
        'Italy' => 'IT',
        'Spain' => 'ES',
        'Portugal' => 'PT',
        'Ireland' => 'IE',
        'Australia' => 'AU',
        'New Zealand' => 'NZ',
        'India' => 'IN',
        'United Arab Emirates' => 'AE',
        'Brazil' => 'BR',
        'Mexico' => 'MX',
        'Other' => 'XX',
    ];
    return $map[$country] ?? 'XX';
}

/** Regional-indicator flag emoji from a country name (Other → 🌐). */
function ask_country_flag($country = null)
{
    $iso = ask_country_iso($country);
    if ($iso === 'XX') {
        return '🌐';
    }
    $chars = preg_split('//u', strtoupper($iso), -1, PREG_SPLIT_NO_EMPTY);
    if (!$chars || count($chars) !== 2) {
        return '🌐';
    }
    $out = '';
    foreach ($chars as $ch) {
        $ord = ord($ch);
        if ($ord < 65 || $ord > 90) {
            return '🌐';
        }
        $out .= mb_chr(0x1F1E6 + ($ord - 65), 'UTF-8');
    }
    return $out;
}

/** Compact currency glyph for menus (₵ instead of GH₵ when possible). */
function ask_currency_glyph($code = null)
{
    $meta = ask_currency_meta($code);
    $symbol = (string) $meta['symbol'];
    $map = [
        'GHS' => '₵',
        'NGN' => '₦',
        'USD' => '$',
        'CAD' => 'C$',
        'AUD' => 'A$',
        'NZD' => 'NZ$',
        'GBP' => '£',
        'EUR' => '€',
        'KES' => 'KSh',
        'ZAR' => 'R',
        'INR' => '₹',
        'AED' => 'AED',
        'BRL' => 'R$',
        'MXN' => 'MX$',
        'XOF' => 'CFA',
    ];
    return $map[$meta['code']] ?? $symbol;
}

/** Sets session currency from a country (signup, profile, guest picker, checkout). */
function ask_set_currency_from_country($country)
{
    $country = trim((string) $country);
    if ($country === '' || !in_array($country, ask_countries(), true)) {
        return;
    }
    $_SESSION['display_country'] = $country;
    $_SESSION['currency'] = ask_currency_for_country($country);
}

function ask_convert_from_ghs($amountGhs, $currency = null)
{
    $currency = strtoupper((string) ($currency ?: ask_active_currency()));
    $rates = ask_fx_from_ghs();
    $rate = (float) ($rates[$currency] ?? 1.0);
    $meta = ask_currency_meta($currency);
    $raw = (float) $amountGhs * $rate;
    if ((int) $meta['decimals'] === 0) {
        return (float) round($raw);
    }
    return round($raw, 2);
}

function ask_convert_to_ghs($amount, $currency)
{
    $currency = strtoupper((string) $currency);
    $rates = ask_fx_from_ghs();
    $rate = (float) ($rates[$currency] ?? 1.0);
    if ($rate <= 0) {
        return (float) $amount;
    }
    return round((float) $amount / $rate, 2);
}

/** Catalog amount (GHS) → formatted string in the shopper’s currency. */
function money($amount, $currency = null)
{
    $currency = $currency ?: ask_active_currency();
    return money_fmt(ask_convert_from_ghs($amount, $currency), $currency);
}

/**
 * Format an amount that is already in the given currency
 * (order totals, paid bookings, preset sales).
 */
function money_fmt($amount, $currency = null)
{
    $meta = ask_currency_meta($currency);
    $decimals = (int) $meta['decimals'];
    $formatted = number_format((float) $amount, $decimals, '.', ',');
    $symbol = $meta['symbol'];
    if ($meta['code'] === 'XOF') {
        return $formatted . ' ' . $symbol;
    }
    if (in_array($meta['code'], ['AED'], true)) {
        return $formatted . ' ' . $symbol;
    }
    return $symbol . $formatted;
}

/** Always show GHS (admin forms and studio reporting). */
function money_base($amount)
{
    return money_fmt((float) $amount, ASK_BASE_CURRENCY);
}

/**
 * Machine-readable GHS amount for elements that change currency in the
 * browser. The visible text is still rendered by money(); this attribute
 * lets app.js re-price it without reloading the page.
 */
function money_ghs($amountGhs)
{
    return number_format((float) $amountGhs, 4, '.', '');
}

/** JSON blob for the front-end money() helper. */
function ask_currency_js_config()
{
    $meta = ask_currency_meta();
    return [
        'code' => $meta['code'],
        'symbol' => $meta['symbol'],
        'label' => $meta['label'],
        'locale' => $meta['locale'],
        'decimals' => (int) $meta['decimals'],
        'rate' => (float) (ask_fx_from_ghs()[$meta['code']] ?? 1),
        'rates' => ask_fx_from_ghs(),
        'country' => ask_active_country(),
    ];
}
