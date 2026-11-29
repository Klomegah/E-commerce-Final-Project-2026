<?php

require_once __DIR__ . '/../core/db_class.php';

class OrderClass extends Database
{
    public function getDeliveryAreas()
    {
        return $this->fetchAll('SELECT * FROM askphotos_delivery_areas WHERE is_active = 1 ORDER BY area_id');
    }

    public function getDeliveryArea($id)
    {
        return $this->fetchOne('SELECT * FROM askphotos_delivery_areas WHERE area_id = ? AND is_active = 1', 'i', [(int) $id]);
    }

    public function create(array $o)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_orders (customer_id, customer_name, customer_email, customer_phone, delivery_address,
                area_id, area_name, ship_city, ship_country, subtotal, delivery_fee, total, access_token)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'issssisssddds',
            [
                $o['customer_id'] ?: null, $o['name'], $o['email'], $o['phone'], $o['address'], $o['area_id'],
                $o['area_name'], $o['city'] ?? $o['area_name'], $o['country'] ?? null,
                $o['subtotal'], $o['delivery_fee'], $o['total'], $o['access_token'],
            ]
        );
        $orderId = $this->lastId();
        $this->log($orderId, null, 'pending', 'Order placed', null);
        return $orderId;
    }

    public function addItem($orderId, array $i)
    {
        $isSoft = !empty($i['is_softcopy']) ? 1 : 0;
        $token = $isSoft ? ($i['download_token'] ?? bin2hex(random_bytes(32))) : null;
        $file = $isSoft ? ($i['softcopy_file'] ?? null) : null;
        return $this->execute(
            'INSERT INTO askphotos_order_items (order_id, print_id, variant_id, print_title, print_code, variant_label, frame, unit_price, qty,
                is_softcopy, download_token, softcopy_file)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iiissssdiiis',
            [
                (int) $orderId, $i['print_id'], $i['variant_id'], $i['title'], $i['code'], $i['variant_label'], $i['frame'],
                $i['unit_price'], $i['qty'], $isSoft, $token, $file,
            ]
        );
    }

    public function setReference($orderId, $reference)
    {
        return $this->execute('UPDATE askphotos_orders SET payment_reference = ? WHERE order_id = ?', 'si', [$reference, (int) $orderId]);
    }

    public function getById($orderId)
    {
        return $this->fetchOne('SELECT * FROM askphotos_orders WHERE order_id = ?', 'i', [(int) $orderId]);
    }

    public function getByReference($reference)
    {
        return $this->fetchOne('SELECT * FROM askphotos_orders WHERE payment_reference = ?', 's', [$reference]);
    }

    public function lockByReference($reference)
    {
        return $this->fetchOne('SELECT * FROM askphotos_orders WHERE payment_reference = ? FOR UPDATE', 's', [$reference]);
    }

    public function getItems($orderId)
    {
        return $this->fetchAll(
            'SELECT i.*, p.slug, p.image,
                    COALESCE(i.softcopy_file, p.softcopy_file) AS softcopy_file_resolved,
                    p.softcopy_original
             FROM askphotos_order_items i
             LEFT JOIN askphotos_prints p ON p.print_id = i.print_id WHERE i.order_id = ?',
            'i', [(int) $orderId]
        );
    }

    public function getSoftcopyItem($itemId, $token)
    {
        $item = $this->fetchOne(
            'SELECT i.*, o.status AS order_status, o.customer_email, o.customer_name, o.access_token AS order_token,
                    COALESCE(i.softcopy_file, p.softcopy_file) AS softcopy_file_resolved,
                    COALESCE(p.softcopy_original, i.print_title) AS softcopy_original
             FROM askphotos_order_items i
             JOIN askphotos_orders o ON o.order_id = i.order_id
             LEFT JOIN askphotos_prints p ON p.print_id = i.print_id
             WHERE i.item_id = ? AND i.is_softcopy = 1',
            'i',
            [(int) $itemId]
        );
        if (!$item || $token === '' || !hash_equals((string) $item['download_token'], $token)) {
            return false;
        }
        return $item;
    }

    public function softcopyForCustomer($customerId)
    {
        return $this->fetchAll(
            "SELECT i.*, o.paid_at, o.order_id, o.status
             FROM askphotos_order_items i
             JOIN askphotos_orders o ON o.order_id = i.order_id
             WHERE o.customer_id = ? AND i.is_softcopy = 1 AND i.download_token IS NOT NULL
               AND o.status NOT IN ('pending', 'failed', 'cancelled', 'refunded')
             ORDER BY o.paid_at DESC, i.item_id DESC",
            'i',
            [(int) $customerId]
        );
    }

    public function bumpSoftcopyDownload($itemId)
    {
        return $this->execute(
            'UPDATE askphotos_order_items SET download_count = download_count + 1 WHERE item_id = ?',
            'i',
            [(int) $itemId]
        );
    }

    public function setEditionNumbers($itemId, $numbers)
    {
        return $this->execute('UPDATE askphotos_order_items SET edition_numbers = ? WHERE item_id = ?', 'si', [$numbers, (int) $itemId]);
    }

    public function setStatus($orderId, $from, $to, $note = null, $by = null)
    {
        $extra = $to === 'paid' ? ', paid_at = COALESCE(paid_at, NOW())' : '';
        $this->execute("UPDATE askphotos_orders SET status = ? $extra WHERE order_id = ?", 'si', [$to, (int) $orderId]);
        $this->log($orderId, $from, $to, $note, $by);
    }

    public function setTracking($orderId, $carrier, $tracking)
    {
        return $this->execute(
            'UPDATE askphotos_orders SET carrier = ?, tracking_number = ? WHERE order_id = ?',
            'ssi', [$carrier, $tracking, (int) $orderId]
        );
    }

    public function setNotes($orderId, $notes)
    {
        return $this->execute('UPDATE askphotos_orders SET admin_notes = ? WHERE order_id = ?', 'si', [$notes, (int) $orderId]);
    }

    public function getLog($orderId)
    {
        return $this->fetchAll(
            'SELECT l.*, c.customer_name AS changed_by_name FROM askphotos_order_status_log l
             LEFT JOIN askphotos_customers c ON c.customer_id = l.changed_by
             WHERE l.order_id = ? ORDER BY l.created_at, l.log_id',
            'i', [(int) $orderId]
        );
    }

    public function getForCustomer($customerId)
    {
        return $this->fetchAll(
            "SELECT * FROM askphotos_orders WHERE customer_id = ? AND status <> 'failed' ORDER BY created_at DESC",
            'i', [(int) $customerId]
        );
    }

    public function listForAdmin($status = '', $search = '', $country = '', $sort = 'newest')
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $where = ['1 = 1'];
        $types = '';
        $params = [];
        if ($status !== '') {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if ($country !== '') {
            $where[] = '(ship_country = ? OR area_name = ?)';
            $types .= 'ss';
            array_push($params, $country, $country);
        }
        if ($search !== '') {
            $where[] = '(customer_name LIKE ? OR customer_email LIKE ? OR ship_country LIKE ? OR ship_city LIKE ? OR order_id = ?)';
            $types .= 'ssssi';
            array_push($params, "%$search%", "%$search%", "%$search%", "%$search%", (int) preg_replace('/\D/', '', $search));
        }
        $orderBy = $sort === 'country'
            ? 'ship_country ASC, ship_city ASC, created_at DESC'
            : 'created_at DESC';
        return $this->fetchAll(
            'SELECT o.*, (SELECT SUM(qty) FROM askphotos_order_items i WHERE i.order_id = o.order_id) AS item_count
             FROM askphotos_orders o WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' LIMIT 200',
            $types, $params
        );
    }

    public function countriesUsed()
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return array_filter(array_column(
            $this->fetchAll('SELECT DISTINCT ship_country FROM askphotos_orders WHERE ship_country IS NOT NULL AND ship_country <> \'\' ORDER BY ship_country'),
            'ship_country'
        ));
    }

    public function countByStatus()
    {
        $rows = $this->fetchAll('SELECT status, COUNT(*) AS n FROM askphotos_orders GROUP BY status');
        return array_column($rows, 'n', 'status');
    }

    /** Revenue from orders that were paid and not cancelled or refunded. */
    public function paidRevenue()
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(total), 0) AS t FROM askphotos_orders
             WHERE paid_at IS NOT NULL AND status NOT IN ('cancelled', 'refunded')"
        );
        return (float) $row['t'];
    }

    /** Old unpaid orders are cancelled so they don't clutter the queue. */
    public function cancelStalePending($hours)
    {
        $stale = $this->fetchAll(
            "SELECT order_id FROM askphotos_orders WHERE status = 'pending' AND created_at < (NOW() - INTERVAL ? HOUR)",
            'i', [(int) $hours]
        );
        foreach ($stale as $row) {
            $this->setStatus($row['order_id'], 'pending', 'failed', 'Payment not completed');
        }
    }

    private function log($orderId, $from, $to, $note, $by)
    {
        $this->execute(
            'INSERT INTO askphotos_order_status_log (order_id, from_status, to_status, note, changed_by) VALUES (?, ?, ?, ?, ?)',
            'isssi', [(int) $orderId, $from, $to, $note, $by]
        );
    }
}
