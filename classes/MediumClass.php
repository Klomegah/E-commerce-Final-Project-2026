<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Save, list, and delete print mediums, and the map the shop uses when it prices a variant.
 *
 * Independent thought and direction:
 * - CrownCare priced by size only. I added medium (paper or frame) because a print here is sold as size plus medium.
 * - Delete has to remove the medium. Same failure I had already hit on sizes.
 */

require_once __DIR__ . '/../core/db_class.php';

class MediumClass extends Database
{
    public function ensureTable()
    {
        $check = $this->conn->query("SHOW TABLES LIKE 'askphotos_print_mediums'");
        $existed = $check && $check->num_rows > 0;
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_print_mediums (
                medium_id INT AUTO_INCREMENT PRIMARY KEY,
                medium_key VARCHAR(40) NOT NULL,
                label VARCHAR(120) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                UNIQUE KEY uq_medium_key (medium_key)
            ) ENGINE=InnoDB"
        );
        if ($existed) {
            return;
        }
        $this->conn->query(
            "INSERT INTO askphotos_print_mediums (medium_key, label, sort_order) VALUES
             ('luster', 'Luster photo paper', 1),
             ('canvas', 'Canvas', 2),
             ('acrylic', 'Acrylic', 3)"
        );
    }

    /** key => label map for forms and the shop. */
    public function getMap($activeOnly = true)
    {
        $this->ensureTable();
        $sql = 'SELECT medium_key, label FROM askphotos_print_mediums';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $rows = $this->fetchAll($sql . ' ORDER BY sort_order ASC, label ASC');
        $map = [];
        foreach ($rows as $r) {
            $map[$r['medium_key']] = $r['label'];
        }
        return $map ?: PRINT_MEDIUMS;
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_print_mediums';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY sort_order ASC, label ASC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_print_mediums WHERE medium_id = ?', 'i', [(int) $id]);
    }

    public function keyFromLabel($label)
    {
        $this->ensureTable();
        $base = preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($label)));
        $base = trim((string) $base, '_');
        $base = substr($base === '' ? 'medium' : $base, 0, 32);
        $key = $base;
        $n = 2;
        while ($this->fetchOne('SELECT medium_id FROM askphotos_print_mediums WHERE medium_key = ?', 's', [$key])) {
            $key = $base . '_' . $n;
            $n++;
        }
        return $key;
    }

    public function save($id, $key, $label, $sortOrder = 0, $isActive = 1)
    {
        $this->ensureTable();
        $key = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($key)));
        $label = trim($label);
        if ($key === '' || $label === '') {
            return false;
        }
        if ($id > 0) {
            return $this->execute(
                'UPDATE askphotos_print_mediums SET medium_key = ?, label = ?, sort_order = ?, is_active = ? WHERE medium_id = ?',
                'ssiii', [$key, $label, (int) $sortOrder, (int) $isActive, (int) $id]
            );
        }
        return $this->execute(
            'INSERT INTO askphotos_print_mediums (medium_key, label, sort_order, is_active) VALUES (?, ?, ?, ?)',
            'ssii', [$key, $label, (int) $sortOrder, (int) $isActive]
        );
    }

    public function delete($id)
    {
        $this->ensureTable();
        return $this->execute('DELETE FROM askphotos_print_mediums WHERE medium_id = ?', 'i', [(int) $id]);
    }
}

/** Live medium list (falls back to PRINT_MEDIUMS constants if DB is empty/offline mid-boot). */
function ask_print_mediums()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    try {
        $map = (new MediumClass())->getMap(true);
    } catch (Throwable $e) {
        $map = PRINT_MEDIUMS;
    }
    return $map;
}
