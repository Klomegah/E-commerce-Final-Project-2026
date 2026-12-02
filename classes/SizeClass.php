<?php

require_once __DIR__ . '/../core/db_class.php';

class SizeClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_print_sizes (
                size_id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(40) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                UNIQUE KEY uq_size_label (label)
            ) ENGINE=InnoDB"
        );
        $n = $this->fetchOne('SELECT COUNT(*) AS n FROM askphotos_print_sizes');
        if (!$n || (int) $n['n'] === 0) {
            $this->conn->query("INSERT INTO askphotos_print_sizes (label, sort_order) VALUES ('A1', 1), ('A2', 2), ('A3', 3), ('A4', 4)");
        } else {
            foreach (['A1' => 1, 'A2' => 2, 'A3' => 3, 'A4' => 4] as $label => $order) {
                $has = $this->fetchOne('SELECT size_id FROM askphotos_print_sizes WHERE label = ?', 's', [$label]);
                if (!$has) {
                    $this->execute(
                        'INSERT IGNORE INTO askphotos_print_sizes (label, sort_order, is_active) VALUES (?, ?, 1)',
                        'si',
                        [$label, $order]
                    );
                }
            }
        }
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
