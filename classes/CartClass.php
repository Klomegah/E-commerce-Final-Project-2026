<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare cart so a line is a print variant and a frame, not a product and a size.
 *
 * Independent thought and direction:
 * - The CrownCare cart methods were repurposed and kept: add, change quantity, remove, clear, and list.
 * - Guest lines merge into the account on sign-in. I wanted that after people could add a print before logging in.
 */

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    public function getItems($customerId)
    {
        return $this->fetchAll(
            'SELECT c.variant_id, c.frame, c.qty FROM askphotos_cart c WHERE c.customer_id = ? ORDER BY c.cart_id',
            'i', [(int) $customerId]
        );
    }

    public function add($customerId, $variantId, $frame, $qty)
    {
        return $this->execute(
            'INSERT INTO askphotos_cart (customer_id, variant_id, frame, qty) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)',
            'iisi', [(int) $customerId, (int) $variantId, $frame, (int) $qty]
        );
    }

    public function setQty($customerId, $variantId, $frame, $qty)
    {
        return $this->execute(
            'UPDATE askphotos_cart SET qty = ? WHERE customer_id = ? AND variant_id = ? AND frame = ?',
            'iiis', [(int) $qty, (int) $customerId, (int) $variantId, $frame]
        );
    }

    public function remove($customerId, $variantId, $frame)
    {
        return $this->execute(
            'DELETE FROM askphotos_cart WHERE customer_id = ? AND variant_id = ? AND frame = ?',
            'iis', [(int) $customerId, (int) $variantId, $frame]
        );
    }

    public function clear($customerId)
    {
        return $this->execute('DELETE FROM askphotos_cart WHERE customer_id = ?', 'i', [(int) $customerId]);
    }
}
