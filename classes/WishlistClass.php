<?php

require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/SchemaClass.php';

class WishlistClass extends Database
{
    public function ensureTable()
    {
        (new SchemaClass())->ensureAll();
    }

    public function add($customerId, $printId)
    {
        $this->ensureTable();
        $customerId = (int) $customerId;
        $printId = (int) $printId;
        if ($customerId < 1 || $printId < 1) {
            return false;
        }
        $this->execute(
            'INSERT IGNORE INTO askphotos_wishlist (customer_id, print_id) VALUES (?, ?)',
            'ii',
            [$customerId, $printId]
        );
        return true;
    }

    public function remove($customerId, $printId)
    {
        $this->ensureTable();
        return $this->execute(
            'DELETE FROM askphotos_wishlist WHERE customer_id = ? AND print_id = ?',
            'ii',
            [(int) $customerId, (int) $printId]
        );
    }

    public function has($customerId, $printId)
    {
        $this->ensureTable();
        $row = $this->fetchOne(
            'SELECT wishlist_id FROM askphotos_wishlist WHERE customer_id = ? AND print_id = ?',
            'ii',
            [(int) $customerId, (int) $printId]
        );
        return (bool) $row;
    }

    public function idsForCustomer($customerId)
    {
        $this->ensureTable();
        $rows = $this->fetchAll(
            'SELECT print_id FROM askphotos_wishlist WHERE customer_id = ?',
            'i',
            [(int) $customerId]
        );
        return array_map(function ($r) {
            return (int) $r['print_id'];
        }, $rows);
    }

    public function listForCustomer($customerId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            "SELECT w.wishlist_id, w.created_at, p.print_id, p.title, p.slug, p.code, p.image,
                    p.edition_type, p.edition_size, p.editions_sold,
                    (SELECT MIN(v.price) FROM askphotos_print_variants v WHERE v.print_id = p.print_id AND v.is_active = 1 AND v.medium <> 'softcopy') AS from_price
             FROM askphotos_wishlist w
             INNER JOIN askphotos_prints p ON p.print_id = w.print_id AND p.deleted_at IS NULL AND p.is_active = 1
             WHERE w.customer_id = ?
             ORDER BY w.created_at DESC",
            'i',
            [(int) $customerId]
        );
    }
}
