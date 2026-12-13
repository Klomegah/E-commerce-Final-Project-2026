<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Add and remove a print for a guest or a customer, and return JSON for the shop button.
 *
 * Independent thought and direction:
 * - I added a wishlist after checking that saving a print to buy later is normal, including as a stand-in for a gift list.
 * - The admin account does not get a wishlist. Same rule as the cart: an admin does not shop.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/WishlistClass.php';
require_once __DIR__ . '/../classes/PrintClass.php';

block_admin_purchase();
if (is_admin()) {
    ask_form_error('Admin accounts do not use a wishlist.');
}

$op = $_POST['op'] ?? '';
$printId = (int) ($_POST['print_id'] ?? 0);
$back = ask_back_url(is_customer() ? BASE_URL . 'views/account.php#wishlist' : BASE_URL . 'views/shop.php');
$wish = new WishlistClass();
$print = $printId ? (new PrintClass())->getById($printId) : false;

if (!$print || !empty($print['deleted_at']) || empty($print['is_active'])) {
    ask_form_error('That print is not available.', [], $back);
}

$done = function ($message, $onWishlist) use ($back, $printId, $op) {
    if (ask_is_ajax()) {
        ask_json([
            'ok' => true,
            'message' => $message,
            'on_wishlist' => (bool) $onWishlist,
            'print_id' => (int) $printId,
            'op' => $op,
            'redirect' => $back,
        ]);
    }
    ask_form_success($back, $message);
};

if ($op === 'add') {
    if (is_customer()) {
        $wish->add(get_customer_id(), $printId);
    } else {
        $wish->guestAdd($printId);
    }
    $done('Saved to your wishlist.', true);
}

if ($op === 'remove') {
    if (is_customer()) {
        $wish->remove(get_customer_id(), $printId);
    } else {
        $wish->guestRemove($printId);
    }
    $done('Removed from your wishlist.', false);
}

ask_form_error('Unknown action.', [], $back);
