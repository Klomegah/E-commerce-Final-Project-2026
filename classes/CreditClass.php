<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Save and list credits, with an image and a link on each client.
 *
 * Independent thought and direction:
 * - Credits are not awards. I asked that after the two pages looked the same.
 * - One organisation can have several jobs. The link opens that work, not a generic connect target.
 */

require_once __DIR__ . '/../core/db_class.php';

class CreditClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_credits (
                credit_id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                url VARCHAR(500) DEFAULT NULL,
                kind ENUM('press','client') NOT NULL DEFAULT 'client',
                image VARCHAR(255) DEFAULT NULL,
                show_marquee TINYINT(1) NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $this->conn->query('UPDATE askphotos_credits SET show_marquee = 1, is_active = 1');
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_credits';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY kind ASC, sort_order ASC, name ASC');
    }

    public function getByKind($kind, $activeOnly = true, $marqueeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_credits WHERE kind = ?';
        $types = 's';
        $params = [$kind];
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        if ($marqueeOnly) {
            $sql .= ' AND show_marquee = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY sort_order ASC, name ASC', $types, $params);
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_credits WHERE credit_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $params = [
            $d['name'],
            $d['url'] ?: null,
            $d['kind'] === 'press' ? 'press' : 'client',
            (int) $d['show_marquee'],
            (int) $d['is_active'],
            (int) $d['sort_order'],
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_credits SET name = ?, url = ?, kind = ?, show_marquee = ?, is_active = ?, sort_order = ?
                 WHERE credit_id = ?',
                'sssiiii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_credits (name, url, kind, show_marquee, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)',
            'sssiii', $params
        );
        return $this->lastId();
    }

    public function setImage($id, $filename)
    {
        $existing = $this->getById($id);
        $ok = $this->execute(
            'UPDATE askphotos_credits SET image = ? WHERE credit_id = ?',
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
        $ok = $this->execute('DELETE FROM askphotos_credits WHERE credit_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image(is_array($existing) ? ($existing['image'] ?? '') : '');
        return $ok;
    }

    /** Seed from settings textareas once, if the table is empty. */
    public function seedFromSettings(array $settings)
    {
        $this->ensureTable();
        $existing = $this->fetchOne('SELECT COUNT(*) AS n FROM askphotos_credits');
        if ((int) ($existing['n'] ?? 0) > 0) {
            return;
        }
        $order = 0;
        foreach (ask_credit_entries($settings['press_names'] ?? '') as $entry) {
            $id = $this->save(0, [
                'name' => $entry['name'],
                'url' => $entry['url'] ?? '',
                'kind' => 'press',
                'show_marquee' => 1,
                'is_active' => 1,
                'sort_order' => $order++,
            ]);
            $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $entry['name'])), '-');
            $svg = __DIR__ . '/../assets/brands/' . $slug . '.svg';
            if ($id && is_file($svg)) {
                /* Keep SVG path as relative asset marker */
                $this->execute(
                    'UPDATE askphotos_credits SET image = ? WHERE credit_id = ?',
                    'si', ['brand:' . $slug . '.svg', $id]
                );
            }
        }
        $order = 0;
        foreach (ask_credit_entries($settings['about_clients'] ?? '') as $entry) {
            $id = $this->save(0, [
                'name' => $entry['name'],
                'url' => $entry['url'] ?? '',
                'kind' => 'client',
                'show_marquee' => 1,
                'is_active' => 1,
                'sort_order' => $order++,
            ]);
            $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $entry['name'])), '-');
            $svg = __DIR__ . '/../assets/brands/' . $slug . '.svg';
            if ($id && is_file($svg)) {
                $this->execute(
                    'UPDATE askphotos_credits SET image = ? WHERE credit_id = ?',
                    'si', ['brand:' . $slug . '.svg', $id]
                );
            }
        }
    }
}

/** Public URL for a credit logo (upload or packaged brand SVG). */
function credit_image_url($image)
{
    if (!$image) {
        return '';
    }
    if (strpos($image, 'brand:') === 0) {
        return asset_url('assets/brands/' . substr($image, 6));
    }
    return print_image_url($image);
}

/** Map credit rows to the brand_mark partial shape. */
function credit_to_brand_entry(array $row)
{
    return [
        'name' => $row['name'],
        'url' => $row['url'] ?: null,
        'image' => $row['image'] ?? null,
        'logo_url' => credit_image_url($row['image'] ?? null),
    ];
}
