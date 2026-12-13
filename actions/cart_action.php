<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Add, update, and remove for a print variant and a frame, including buy-now and the JSON reply used by the shop page.
 *
 * Independent thought and direction:
 * - The CrownCare cart actions were repurposed and kept: add, change the quantity, and remove.
 * - A line is a size and a medium, not a single product id. I set that when prints stopped being one fixed price.
 * - An admin cannot add to the cart. I asked for the cart icon to be taken off the admin header as well.
 */
/* Add, update or remove a cart line. Stays on the page when sent with JavaScript. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/MediumClass.php';

block_admin_purchase();

$cart = new CartController();
$customerId = get_customer_id();
$op = $_POST['op'] ?? 'add';
$variantId = (int) ($_POST['variant_id'] ?? 0);
$frame = (string) ($_POST['frame'] ?? 'none');
$qty = (int) ($_POST['qty'] ?? 1);
$buyNow = !empty($_POST['buy_now']);

if ($op === 'add' || $op === 'buy_now') {
    $ok = $cart->add($variantId, $frame, max(1, $qty), $customerId);
    $message = $ok ? ($cart->lastMessage ?: 'Item added to your cart.') : $cart->lastMessage;
    if ($op === 'buy_now') {
        $buyNow = true;
    }
} elseif ($op === 'update') {
    $ok = $cart->updateQty($variantId, $frame, $qty, $customerId);
    $message = $cart->lastMessage;
} else {
    $ok = $cart->remove($variantId, $frame, $customerId);
    $message = 'Removed from your cart.';
}

$itemPayload = null;
if ($ok && ($op === 'add' || $op === 'buy_now')) {
    $variant = (new PrintClass())->getVariant($variantId);
    if ($variant) {
        $frame = $cart->normaliseFrame($variant, $frame);
        $itemPayload = [
            'title' => $variant['title'],
            'slug' => $variant['slug'] ?? '',
            'image' => print_image_url($variant['image'] ?? null),
            'variant_label' => trim(($variant['size_label'] ?? '') . ' · ' . (ask_print_mediums()[$variant['medium']] ?? (PRINT_MEDIUMS[$variant['medium']] ?? $variant['medium']))),
            'frame_label' => 'Unframed',
            'qty' => max(1, $qty),
        ];
    }
}

$count = $cart->getCount($customerId);

if ($buyNow && $ok && !ask_is_ajax()) {
    redirect(BASE_URL . 'views/checkout.php');
}

if (ask_is_ajax()) {
    ask_json([
        'ok' => (bool) $ok,
        'message' => $message,
        'count' => $count,
        'total' => money($cart->getTotal($customerId)),
        'item' => $itemPayload,
        'buy_now' => $buyNow,
        'redirect' => ($buyNow && $ok) ? (BASE_URL . 'views/checkout.php') : null,
    ], $ok ? 200 : 422);
}

$_SESSION[$ok ? 'success' : 'error'] = $message ?: ($ok ? 'Cart updated.' : 'Something went wrong.');
redirect($op === 'add' ? ask_back_url() : BASE_URL . 'views/cart.php');
