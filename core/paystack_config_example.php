<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Public example with placeholder keys, from the CrownCare example file.
 *
 * Independent thought and direction:
 * - The live and test keys are mine, in paystack_config.php, not in this file.
 * - I decided the shop takes live payment, and I wrote the client the steps to put her own Paystack keys on the host.
 */

/* Copy to paystack_config.php and add your Paystack test keys. */

if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_MODE', 'live');
    define('PAYSTACK_PUBLIC_KEY', 'pk_live_your_public_key');
    define('PAYSTACK_SECRET_KEY', 'sk_live_your_secret_key');
    define('PAYSTACK_CURRENCY', 'GHS');
}
