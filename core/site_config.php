<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare site config into constants for this studio: name, contact email, Instagram, and Accra as the timezone.
 *
 * Independent thought and direction:
 * - CrownCare kept the shop name, contact address, and timezone in site_config.php. I kept that file and filled it for ASK Photo Print Shop.
 * - The Instagram address is the studio's. Bookings and the admin clock use Africa/Accra, which I set.
 */

/* Studio details for AskPhotos (Cianeh A. Kpukuyou). */

const ASK_SITE_NAME = 'AskPhotos';
const ASK_OWNER_NAME = 'Cianeh';
const ASK_OWNER_FULL = 'Cianeh A. Kpukuyou';
const ASK_CONTACT_EMAIL = 'Askphotoscompany@gmail.com';
const ASK_CONTACT_PHONE = '';
const ASK_LOCATION = 'Accra, Ghana';
const ASK_CURRENCY_SYMBOL = 'GH₵';

/* Units of each currency per 1 GHS. Catalog prices stay in cedis.
   One entry per currency used by ask_country_currency_map(). */
const ASK_FX_FROM_GHS = [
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
const ASK_INSTAGRAM = 'https://www.instagram.com/askphotos_/';
const ASK_ADMIN_TZ = 'Africa/Accra';
const ASK_OWNER_TZ = 'Africa/Accra';

/* Fallback public address of the site, used when the current host is missing
   or not one of ours. Keep the Railway URL here so the app still has a working
   address if the custom domain fails. Request-time links prefer the host the
   visitor is actually on. Render sets RENDER_EXTERNAL_URL. Local XAMPP keeps
   the localhost address. */
if (!defined('ASK_SITE_URL')) {
    $publicUrl = getenv('ASK_SITE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: '';
    if ($publicUrl === '') {
        $railwayDomain = getenv('RAILWAY_PUBLIC_DOMAIN');
        if (is_string($railwayDomain) && $railwayDomain !== '') {
            $publicUrl = 'https://' . preg_replace('#^https?://#', '', rtrim($railwayDomain, '/'));
        }
    }
    if (is_string($publicUrl) && $publicUrl !== '') {
        define('ASK_SITE_URL', rtrim($publicUrl, '/'));
    } else {
        define('ASK_SITE_URL', 'http://localhost' . rtrim(BASE_URL, '/'));
    }
}

/* Unpaid orders older than this are cancelled when a new checkout starts. */
const ASK_PENDING_ORDER_HOURS = 24;
