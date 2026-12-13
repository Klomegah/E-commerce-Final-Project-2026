<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - Save, list, and delete exhibitions, including an optional image.
 *
 * Independent thought and direction:
 * - Exhibitions are their own page, separate from the portfolio book. The client asked for that record.
 * - I directed the page. This class is the storage behind the form.
 */

require_once __DIR__ . '/../core/db_class.php';

class ExhibitionClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_exhibitions (
                exhibition_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                venue VARCHAR(200) DEFAULT NULL,
                location VARCHAR(150) DEFAULT NULL,
                year_label VARCHAR(40) DEFAULT NULL,
                url VARCHAR(500) DEFAULT NULL,
                note TEXT,
                image VARCHAR(255) DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_exhibitions';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY year_label DESC, exhibition_id DESC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_exhibitions WHERE exhibition_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $params = [
            $d['title'],
            $d['venue'] ?: null,
            $d['location'] ?: null,
            $d['year_label'] ?: null,
            $d['url'] ?: null,
            $d['note'] ?: null,
            (int) $d['is_active'],
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_exhibitions SET title = ?, venue = ?, location = ?, year_label = ?, url = ?, note = ?,
                    is_active = ? WHERE exhibition_id = ?',
                'ssssssii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_exhibitions (title, venue, location, year_label, url, note, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssssi', $params
        );
        return $this->lastId();
    }

    public function setImage($id, $filename)
    {
        $existing = $this->getById($id);
        $ok = $this->execute(
            'UPDATE askphotos_exhibitions SET image = ? WHERE exhibition_id = ?',
            'si', [$filename ?: null, (int) $id]
        );
        if (!function_exists('ask_drop_previous_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_drop_previous_image(is_array($existing) ? ($existing['image'] ?? '') : '', $filename ?: '');
        return $ok;
    }

    public function delete($id)
    {
        $existing = $this->getById($id);
        $ok = $this->execute('DELETE FROM askphotos_exhibitions WHERE exhibition_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image(is_array($existing) ? ($existing['image'] ?? '') : '');
        return $ok;
    }
}
