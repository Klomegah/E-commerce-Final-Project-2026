<?php

/* Studio details for AskPhotos (Sianeh A. Kpukuyou). */

const ASK_SITE_NAME = 'AskPhotos';
const ASK_OWNER_NAME = 'Sianeh';
const ASK_OWNER_FULL = 'Sianeh A. Kpukuyou';
const ASK_CONTACT_EMAIL = 'Askphotoscompany@gmail.com';
const ASK_CONTACT_PHONE = '';
const ASK_LOCATION = 'Accra, Ghana';
const ASK_CURRENCY_SYMBOL = 'GH₵';
const ASK_INSTAGRAM = 'https://www.instagram.com/askphotos_/';
const ASK_ADMIN_TZ = 'Africa/Accra';
const ASK_OWNER_TZ = 'Africa/Accra';

/* Public address of the site, used for emails and Paystack callbacks.
   Render sets RENDER_EXTERNAL_URL. Local XAMPP keeps the localhost address. */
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
