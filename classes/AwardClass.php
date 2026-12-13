<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - Save, list, and delete awards, including an optional image.
 *
 * Independent thought and direction:
 * - Awards stay their own page, separate from credits. I checked that after the two were easy to confuse.
 * - The entries are the studio's awards, which I add in admin. The class itself was generated.
 */

require_once __DIR__ . '/../core/db_class.php';

class AwardClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_awards (
                award_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                body VARCHAR(200) NOT NULL,
                year_label VARCHAR(40) DEFAULT NULL,
                url VARCHAR(500) DEFAULT NULL,
                related_type VARCHAR(40) DEFAULT NULL,
                related_id INT DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $col = $this->fetchOne("SHOW COLUMNS FROM askphotos_awards LIKE 'image'");
        if (!$col) {
            $this->conn->query('ALTER TABLE askphotos_awards ADD COLUMN image VARCHAR(255) DEFAULT NULL AFTER url');
        }
        $this->conn->query('UPDATE askphotos_awards SET is_active = 1');
    }

    public function setImage($id, $filename)
    {
        $this->ensureTable();
        $existing = $this->getById($id);
        $ok = $this->execute(
            'UPDATE askphotos_awards SET image = ? WHERE award_id = ?',
            'si',
            [$filename ?: null, (int) $id]
        );
        if (!function_exists('ask_drop_previous_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_drop_previous_image(is_array($existing) ? ($existing['image'] ?? '') : '', $filename ?: '');
        return $ok;
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_awards';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY year_label DESC, award_id DESC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_awards WHERE award_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $params = [
            $d['title'],
            $d['body'],
            $d['year_label'] ?: null,
            $d['url'] ?: null,
            $d['related_type'] ?: null,
            $d['related_id'] ? (int) $d['related_id'] : null,
            (int) $d['is_active'],
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_awards SET title = ?, body = ?, year_label = ?, url = ?, related_type = ?, related_id = ?, is_active = ?
                 WHERE award_id = ?',
                'sssssiii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_awards (title, body, year_label, url, related_type, related_id, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'sssssii', $params
        );
        return $this->lastId();
    }

    public function delete($id)
    {
        $this->ensureTable();
        $existing = $this->getById($id);
        $ok = $this->execute('DELETE FROM askphotos_awards WHERE award_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image(is_array($existing) ? ($existing['image'] ?? '') : '');
        return $ok;
    }

    public function resolveRelatedHref($type, $id)
    {
        $id = (int) $id;
        if ($id < 1 || !$type) {
            return null;
        }
        if ($type === 'print') {
            $p = $this->fetchOne('SELECT slug FROM askphotos_prints WHERE print_id = ? AND is_active = 1', 'i', [$id]);
            return $p ? BASE_URL . 'views/print.php?slug=' . rawurlencode($p['slug']) : null;
        }
        if ($type === 'portfolio') {
            return BASE_URL . 'views/portfolio.php#work-' . $id;
        }
        if ($type === 'behind') {
            try {
                $b = $this->fetchOne('SELECT slug, is_published FROM askphotos_behind WHERE behind_id = ?', 'i', [$id]);
                if (!$b || $b['slug'] === '') {
                    return null;
                }
                if (empty($b['is_published']) && !is_admin()) {
                    return null;
                }
                return BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($b['slug']);
            } catch (Throwable $e) {
                return null;
            }
        }
        return null;
    }
}
