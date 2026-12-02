<?php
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
    $variant = (new PrintClass())->getVariant($variantId);
    if ($variant && ($variant['medium'] ?? '') === 'softcopy' && empty($_POST['license_agreed'])) {
        $ok = false;
        $message = 'Please agree to the softcopy licence before adding this to your cart.';
    } else {
        $ok = $cart->add($variantId, $frame, max(1, $qty), $customerId);
        $message = $ok ? ($cart->lastMessage ?: 'Item added to your cart.') : $cart->lastMessage;
        if ($op === 'buy_now') {
            $buyNow = true;
        }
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
            'variant_label' => ($variant['medium'] ?? '') === 'softcopy'
                ? (ask_print_mediums()[$variant['medium']] ?? 'Softcopy')
                : trim(($variant['size_label'] ?? '') . ' · ' . (ask_print_mediums()[$variant['medium']] ?? (PRINT_MEDIUMS[$variant['medium']] ?? $variant['medium']))),
            'frame_label' => ($variant['medium'] ?? '') === 'softcopy' ? 'Digital download' : 'Unframed',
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
