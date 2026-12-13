<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Guest and customer wishlist, and merging the guest list into the account on sign-in.
 *
 * Independent thought and direction:
 * - CrownCare had no wishlist. I added one after checking that saving a print for later is normal, including as a gift list.
 * - The admin account does not get one. Same rule as the cart.
 */

require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/SchemaClass.php';

class WishlistClass extends Database
{
    public function ensureTable()
    {
        (new SchemaClass())->ensureAll();
    }

    /** Guest wishlist print IDs held in the session until sign-in. */
    public function guestIds()
    {
        if (!isset($_SESSION['guest_wishlist']) || !is_array($_SESSION['guest_wishlist'])) {
            $_SESSION['guest_wishlist'] = [];
        }
        $ids = [];
        foreach ($_SESSION['guest_wishlist'] as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $_SESSION['guest_wishlist'] = array_values($ids);
        return $_SESSION['guest_wishlist'];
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

    public function guestAdd($printId)
    {
        $printId = (int) $printId;
        if ($printId < 1) {
            return false;
        }
        $ids = $this->guestIds();
        if (!in_array($printId, $ids, true)) {
            $ids[] = $printId;
        }
        $_SESSION['guest_wishlist'] = $ids;
        return true;
    }

    public function guestRemove($printId)
    {
        $printId = (int) $printId;
        $_SESSION['guest_wishlist'] = array_values(array_filter(
            $this->guestIds(),
            static function ($id) use ($printId) {
                return (int) $id !== $printId;
            }
        ));
        return true;
    }

    public function guestHas($printId)
    {
        return in_array((int) $printId, $this->guestIds(), true);
    }

    /** Print IDs for whoever is browsing — customer DB list or guest session. */
    public function idsForViewer()
    {
        if (function_exists('is_customer') && is_customer()) {
            return $this->idsForCustomer(get_customer_id());
        }
        if (function_exists('is_admin') && is_admin()) {
            return [];
        }
        return $this->guestIds();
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
                    (SELECT MIN(v.price) FROM askphotos_print_variants v WHERE v.print_id = p.print_id AND v.is_active = 1) AS from_price
             FROM askphotos_wishlist w
             INNER JOIN askphotos_prints p ON p.print_id = w.print_id AND p.deleted_at IS NULL AND p.is_active = 1
             WHERE w.customer_id = ?
             ORDER BY w.created_at DESC",
            'i',
            [(int) $customerId]
        );
    }

    public function listByIds(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $this->ensureTable();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $rows = $this->fetchAll(
            "SELECT p.print_id, p.title, p.slug, p.code, p.image,
                    p.edition_type, p.edition_size, p.editions_sold,
                    (SELECT MIN(v.price) FROM askphotos_print_variants v WHERE v.print_id = p.print_id AND v.is_active = 1) AS from_price
             FROM askphotos_prints p
             WHERE p.print_id IN ($placeholders) AND p.deleted_at IS NULL AND p.is_active = 1",
            $types,
            $ids
        );
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['print_id']] = $row;
        }
        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }
        return $ordered;
    }

    /** Moves guest hearts into the signed-in wishlist after login. */
    public function mergeGuestIntoCustomer($customerId)
    {
        $customerId = (int) $customerId;
        if ($customerId < 1) {
            return;
        }
        foreach ($this->guestIds() as $printId) {
            $print = $this->fetchOne(
                'SELECT print_id FROM askphotos_prints
                 WHERE print_id = ? AND deleted_at IS NULL AND is_active = 1',
                'i',
                [(int) $printId]
            );
            if ($print) {
                $this->add($customerId, (int) $printId);
            }
        }
        $_SESSION['guest_wishlist'] = [];
    }
}
