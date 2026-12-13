<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Pulled CrownCare's size list out of the product class into its own save and delete.
 *
 * Independent thought and direction:
 * - Sizes in CrownCare were a list on the product. I kept a size list, renamed for prints (A4, A3, and the rest).
 * - Delete has to remove the row. I found a confirm button that left the size on the page.
 */

require_once __DIR__ . '/../core/db_class.php';

class SizeClass extends Database
{
    public function ensureTable()
    {
        $check = $this->conn->query("SHOW TABLES LIKE 'askphotos_print_sizes'");
        $existed = $check && $check->num_rows > 0;
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_print_sizes (
                size_id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(40) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                UNIQUE KEY uq_size_label (label)
            ) ENGINE=InnoDB"
        );
        if (!$existed) {
            $this->conn->query(
                "INSERT INTO askphotos_print_sizes (label, sort_order, is_active) VALUES ('A0', 1, 1), ('A1', 2, 1)"
            );
            $this->markSizeCatalog();
            return;
        }
        $this->lockSizeCatalogOnce();
    }

    /** One-time: drop the old forced A2/A3/A4 list. After this, a delete stays deleted. */
    private function lockSizeCatalogOnce()
    {
        $flag = $this->fetchOne(
            "SELECT setting_value FROM askphotos_settings WHERE setting_key = 'print_size_catalog' LIMIT 1"
        );
        if ($flag && ($flag['setting_value'] ?? '') === 'a0-a1') {
            return;
        }

        $this->conn->query("DELETE FROM askphotos_print_sizes WHERE label NOT IN ('A0', 'A1')");
        foreach (['A0' => 1, 'A1' => 2] as $label => $order) {
            $has = $this->fetchOne('SELECT size_id FROM askphotos_print_sizes WHERE label = ?', 's', [$label]);
            if (!$has) {
                $this->execute(
                    'INSERT INTO askphotos_print_sizes (label, sort_order, is_active) VALUES (?, ?, 1)',
                    'si',
                    [$label, $order]
                );
            } else {
                $this->execute(
                    'UPDATE askphotos_print_sizes SET sort_order = ?, is_active = 1 WHERE label = ?',
                    'is',
                    [$order, $label]
                );
            }
        }
        $variants = $this->conn->query("SHOW TABLES LIKE 'askphotos_print_variants'");
        if ($variants && $variants->num_rows > 0) {
            $this->conn->query(
                "UPDATE askphotos_print_variants
                 SET is_active = 0
                 WHERE is_active = 1
                   AND size_label NOT IN ('A0', 'A1')"
            );
        }
        $this->markSizeCatalog();
    }

    private function markSizeCatalog()
    {
        $this->execute(
            "INSERT INTO askphotos_settings (setting_key, setting_value) VALUES ('print_size_catalog', 'a0-a1')
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_print_sizes';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY sort_order ASC, label ASC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_print_sizes WHERE size_id = ?', 'i', [(int) $id]);
    }

    public function save($id, $label, $sortOrder = 0, $isActive = 1)
    {
        $this->ensureTable();
        $label = trim($label);
        if ($label === '') {
            return false;
        }
        if ($id > 0) {
            return $this->execute(
                'UPDATE askphotos_print_sizes SET label = ?, sort_order = ?, is_active = ? WHERE size_id = ?',
                'siii', [$label, (int) $sortOrder, (int) $isActive, (int) $id]
            );
        }
        return $this->execute(
            'INSERT INTO askphotos_print_sizes (label, sort_order, is_active) VALUES (?, ?, ?)',
            'sii', [$label, (int) $sortOrder, (int) $isActive]
        );
    }

    public function delete($id)
    {
        $this->ensureTable();
        return $this->execute('DELETE FROM askphotos_print_sizes WHERE size_id = ?', 'i', [(int) $id]);
    }
}
