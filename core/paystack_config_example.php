<?php

/* Copy to paystack_config.php and add your Paystack test keys. */

if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_MODE', 'test');
    define('PAYSTACK_PUBLIC_KEY', 'pk_test_your_public_key');
    define('PAYSTACK_SECRET_KEY', 'sk_test_your_secret_key');
    define('PAYSTACK_CURRENCY', 'GHS');
}
