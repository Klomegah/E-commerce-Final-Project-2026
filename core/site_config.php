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

/* Public address of the site, used for emails and Paystack callbacks. */
if (!defined('ASK_SITE_URL')) {
    define('ASK_SITE_URL', 'http://localhost' . rtrim(BASE_URL, '/'));
}

/* Unpaid orders older than this are cancelled when a new checkout starts. */
const ASK_PENDING_ORDER_HOURS = 24;
