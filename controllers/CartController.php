<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare cart controller so a line is a print variant and a frame, including a guest cart that merges on sign-in.
 *
 * Independent thought and direction:
 * - The CrownCare cart controller was repurposed and kept: add, change quantity, remove, clear, and list.
 * - A line is a size and a medium. I set that when one price per print stopped matching how the studio sells.
 * - Someone can add a print before they sign in. I wanted that bag to move onto the account at login, and I blocked the admin from having a cart.
 */

require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/MediumClass.php';

/*
 * Cart for signed-in customers (database) and guests (session).
 * A line is a variant (print × size × medium). Frames are preview-only and never sold.
 * Guest lines live in $_SESSION['guest_cart'] under "variantId:none".
 */
class CartController
{
    private $cart;
    private $prints;

    public $lastMessage = '';

    public function __construct()
    {
        $this->cart = new CartClass();
        $this->prints = new PrintClass();
    }

    private function key($variantId, $frame)
    {
        return (int) $variantId . ':' . $frame;
    }

    private function guestCart()
    {
        if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
            $_SESSION['guest_cart'] = [];
        }
        return $_SESSION['guest_cart'];
    }

    /** Prints ship unframed — frame choice is visualisation only. */
    public function normaliseFrame($variant, $frame)
    {
        return 'none';
    }

    /** Limited editions can't be added beyond what remains. */
    private function remaining($variant)
    {
        if ($variant['edition_type'] !== 'limited') {
            return PHP_INT_MAX;
        }
        return max(0, (int) $variant['edition_size'] - (int) $variant['editions_sold']);
    }

    private function qtyForPrint($printId, $customerId)
    {
        $n = 0;
        foreach ($this->getItems($customerId) as $item) {
            if ((int) $item['print_id'] === (int) $printId) {
                $n += $item['qty'];
            }
        }
        return $n;
    }

    public function add($variantId, $frame, $qty, $customerId)
    {
        $variant = $this->prints->getVariant($variantId);
        if (!$variant || !$variant['is_active'] || !$variant['print_active'] || !empty($variant['deleted_at']) || $qty < 1) {
            $this->lastMessage = 'That print option is no longer available.';
            return false;
        }
        $frame = $this->normaliseFrame($variant, $frame);

        $left = $this->remaining($variant) - $this->qtyForPrint($variant['print_id'], $customerId);
        if ($left <= 0) {
            $this->lastMessage = 'Sorry, no prints of this edition are left.';
            return false;
        }
        if ($qty > $left) {
            $qty = $left;
            $this->lastMessage = 'Only ' . $left . ' left in this edition, so we added ' . $left . '.';
        }

        if (!is_logged_in()) {
            $cart = $this->guestCart();
            $k = $this->key($variantId, $frame);
            $cart[$k] = ($cart[$k] ?? 0) + $qty;
            $_SESSION['guest_cart'] = $cart;
            return true;
        }
        $this->cart->add($customerId, $variantId, $frame, $qty);
        return true;
    }

    public function updateQty($variantId, $frame, $qty, $customerId)
    {
        if ($qty < 1) {
            return $this->remove($variantId, $frame, $customerId);
        }
        $variant = $this->prints->getVariant($variantId);
        if (!$variant) {
            return false;
        }
        $current = 0;
        foreach ($this->getItems($customerId) as $item) {
            if ((int) $item['variant_id'] === (int) $variantId && $item['frame'] === $frame) {
                $current = $item['qty'];
            }
        }
        $left = $this->remaining($variant) - ($this->qtyForPrint($variant['print_id'], $customerId) - $current);
        if ($qty > $left) {
            $qty = max(1, $left);
            $this->lastMessage = 'Only ' . $left . ' left in this edition.';
        }

        if (!is_logged_in()) {
            $cart = $this->guestCart();
            $cart[$this->key($variantId, $frame)] = $qty;
            $_SESSION['guest_cart'] = $cart;
            return true;
        }
        $this->cart->setQty($customerId, $variantId, $frame, $qty);
        return true;
    }

    public function remove($variantId, $frame, $customerId)
    {
        if (!is_logged_in()) {
            $cart = $this->guestCart();
            unset($cart[$this->key($variantId, $frame)]);
            $_SESSION['guest_cart'] = $cart;
            return true;
        }
        $this->cart->remove($customerId, $variantId, $frame);
        return true;
    }

    public function clear($customerId)
    {
        if (!is_logged_in()) {
            $_SESSION['guest_cart'] = [];
            return;
        }
        $this->cart->clear($customerId);
    }

    /**
     * Cart lines with print details and prices. Lines whose print or variant
     * was archived are dropped quietly.
     */
    public function getItems($customerId)
    {
        $raw = [];
        if (!is_logged_in()) {
            foreach ($this->guestCart() as $k => $qty) {
                [$variantId, $frame] = array_pad(explode(':', (string) $k, 2), 2, 'none');
                $raw[] = ['variant_id' => (int) $variantId, 'frame' => $frame, 'qty' => (int) $qty];
            }
        } else {
            $raw = $this->cart->getItems($customerId);
        }

        $items = [];
        foreach ($raw as $r) {
            $v = $this->prints->getVariant($r['variant_id']);
            if (!$v || !$v['is_active'] || !$v['print_active'] || !empty($v['deleted_at']) || (int) $r['qty'] < 1) {
                $this->remove($r['variant_id'], $r['frame'], $customerId);
                continue;
            }
            $frame = 'none';
            $unit = (float) $v['price'];
            $mediumLabel = ask_print_mediums()[$v['medium']] ?? (PRINT_MEDIUMS[$v['medium']] ?? $v['medium']);
            $items[] = [
                'variant_id' => (int) $v['variant_id'],
                'print_id' => (int) $v['print_id'],
                'title' => $v['title'],
                'slug' => $v['slug'],
                'code' => $v['code'],
                'image' => $v['image'],
                'edition_type' => $v['edition_type'],
                'medium' => $v['medium'],
                'variant_label' => $v['size_label'] . ' · ' . $mediumLabel,
                'frame' => $frame,
                'frame_label' => 'Unframed',
                'unit_price' => $unit,
                'qty' => (int) $r['qty'],
                'line_total' => $unit * (int) $r['qty'],
            ];
        }
        return $items;
    }

    public function getCount($customerId)
    {
        return array_sum(array_column($this->getItems($customerId), 'qty'));
    }

    public function getTotal($customerId)
    {
        return array_sum(array_column($this->getItems($customerId), 'line_total'));
    }

    /** Moves the guest cart into the database cart after sign-in, skipping archived prints. */
    public function mergeGuestCart($customerId)
    {
        foreach ($this->guestCart() as $k => $qty) {
            [$variantId, $frame] = array_pad(explode(':', (string) $k, 2), 2, 'none');
            $v = $this->prints->getVariant((int) $variantId);
            if ($v && $v['is_active'] && $v['print_active'] && (int) $qty > 0) {
                $this->cart->add($customerId, (int) $variantId, $this->normaliseFrame($v, $frame), (int) $qty);
            }
        }
        $_SESSION['guest_cart'] = [];
    }
}
