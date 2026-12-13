<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Stories: draft or published, cover image, and the links under a story.
 *
 * Independent thought and direction:
 * - The public list is only stories saved here. I rejected a page that invented a fixed set of thirteen.
 * - I reported covers and inline images missing on the live site after a restart, so a saved story has to keep its files.
 * - A link under a story is a real URL. I removed the forced choice of portfolio, shop, or exhibition.
 */

require_once __DIR__ . '/../core/db_class.php';

class BehindClass extends Database
{
    public const THEMES = [
        'plaster' => 'Plaster',
        'night' => 'Night',
        'ember' => 'Ember',
        'ink' => 'Ink',
    ];

    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_behind (
                behind_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                slug VARCHAR(220) NOT NULL UNIQUE,
                excerpt VARCHAR(400) DEFAULT NULL,
                body_html MEDIUMTEXT,
                cover_image VARCHAR(255) DEFAULT NULL,
                theme VARCHAR(40) NOT NULL DEFAULT 'plaster',
                is_published TINYINT(1) NOT NULL DEFAULT 0,
                published_at DATETIME DEFAULT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_behind_links (
                link_id INT AUTO_INCREMENT PRIMARY KEY,
                behind_id INT NOT NULL,
                link_type VARCHAR(40) NOT NULL DEFAULT 'url',
                label VARCHAR(200) NOT NULL,
                url VARCHAR(500) DEFAULT NULL,
                ref_id INT DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                KEY idx_behind_links (behind_id)
            ) ENGINE=InnoDB"
        );
    }

    public function getPublished()
    {
        $this->ensureTable();
        return $this->fetchAll(
            'SELECT * FROM askphotos_behind WHERE is_published = 1 ORDER BY published_at DESC, behind_id DESC'
        );
    }

    public function getAllForAdmin()
    {
        $this->ensureTable();
        return $this->fetchAll('SELECT * FROM askphotos_behind ORDER BY updated_at DESC, behind_id DESC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_behind WHERE behind_id = ?', 'i', [(int) $id]);
    }

    public function getBySlug($slug, $publishedOnly = true)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_behind WHERE slug = ?';
        if ($publishedOnly) {
            $sql .= ' AND is_published = 1';
        }
        return $this->fetchOne($sql, 's', [$slug]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $theme = isset(self::THEMES[$d['theme']]) ? $d['theme'] : 'plaster';
        $published = !empty($d['is_published']) ? 1 : 0;

        if ($id > 0) {
            $existing = $this->getById($id);
            $publishedAt = $existing['published_at'] ?? null;
            if ($published && !$publishedAt) {
                $publishedAt = gmdate('Y-m-d H:i:s');
            }
            if (!$published) {
                $publishedAt = null;
            }
            $this->execute(
                'UPDATE askphotos_behind SET title = ?, excerpt = ?, body_html = ?, theme = ?, is_published = ?, published_at = ?
                 WHERE behind_id = ?',
                'ssssisi',
                [$d['title'], $d['excerpt'] ?: null, $d['body_html'], $theme, $published, $publishedAt, (int) $id]
            );
            return (int) $id;
        }

        $slug = $this->uniqueSlug(slugify($d['title']));
        $publishedAt = $published ? gmdate('Y-m-d H:i:s') : null;
        $this->execute(
            'INSERT INTO askphotos_behind (title, slug, excerpt, body_html, theme, is_published, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'sssssis',
            [$d['title'], $slug, $d['excerpt'] ?: null, $d['body_html'], $theme, $published, $publishedAt]
        );
        return $this->lastId();
    }

    public function setCover($id, $filename)
    {
        $existing = $this->getById($id);
        $ok = $this->execute(
            'UPDATE askphotos_behind SET cover_image = ? WHERE behind_id = ?',
            'si', [$filename ?: null, (int) $id]
        );
        if (!function_exists('ask_drop_previous_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_drop_previous_image(is_array($existing) ? ($existing['cover_image'] ?? '') : '', $filename ?: '');
        return $ok;
    }

    public function delete($id)
    {
        $this->ensureTable();
        $existing = $this->getById($id);
        $this->execute('DELETE FROM askphotos_behind_links WHERE behind_id = ?', 'i', [(int) $id]);
        $ok = $this->execute('DELETE FROM askphotos_behind WHERE behind_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image(is_array($existing) ? ($existing['cover_image'] ?? '') : '');
        foreach (ask_html_images(is_array($existing) ? ($existing['body_html'] ?? '') : '') as $name) {
            ask_forget_image($name);
        }
        return $ok;
    }

    public function getLinks($behindId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            'SELECT * FROM askphotos_behind_links WHERE behind_id = ? ORDER BY sort_order ASC, link_id ASC',
            'i', [(int) $behindId]
        );
    }

    public function replaceLinks($behindId, array $rows)
    {
        $this->ensureTable();
        $this->execute('DELETE FROM askphotos_behind_links WHERE behind_id = ?', 'i', [(int) $behindId]);
        $order = 0;
        foreach ($rows as $r) {
            $type = $r['link_type'] ?? 'url';
            if (!isset(PRINT_LINK_TYPES[$type]) && $type !== 'behind') {
                continue;
            }
            $label = trim($r['label'] ?? '');
            if ($label === '') {
                continue;
            }
            $url = trim($r['url'] ?? '');
            $refId = (int) ($r['ref_id'] ?? 0);
            if ($type === 'url') {
                if ($url === '' || !preg_match('#^https?://#i', $url)) {
                    continue;
                }
                $refId = null;
            } elseif ($refId < 1) {
                continue;
            } else {
                $url = null;
            }
            $this->execute(
                'INSERT INTO askphotos_behind_links (behind_id, link_type, label, url, ref_id, sort_order) VALUES (?, ?, ?, ?, ?, ?)',
                'isssii',
                [(int) $behindId, $type, $label, $url, $refId, $order++]
            );
        }
    }

    public function getResolvedLinks($behindId)
    {
        $out = [];
        foreach ($this->getLinks($behindId) as $row) {
            $href = $this->resolveHref($row);
            if (!$href) {
                continue;
            }
            $out[] = [
                'label' => $row['label'],
                'href' => $href,
                'external' => $row['link_type'] === 'url',
            ];
        }
        return $out;
    }

    /** Posts that link to a print (for reverse “Go deeper”). */
    public function getPublishedLinkingToPrint($printId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            "SELECT b.behind_id, b.title, b.slug FROM askphotos_behind b
             JOIN askphotos_behind_links l ON l.behind_id = b.behind_id
             WHERE b.is_published = 1 AND l.link_type = 'print' AND l.ref_id = ?
             ORDER BY b.published_at DESC",
            'i', [(int) $printId]
        );
    }

    /** Posts that link to a portfolio work (featured flipbook → Behind The Image). */
    public function getPublishedLinkingToPortfolio($itemId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            "SELECT b.behind_id, b.title, b.slug, b.excerpt FROM askphotos_behind b
             JOIN askphotos_behind_links l ON l.behind_id = b.behind_id
             WHERE b.is_published = 1 AND l.link_type = 'portfolio' AND l.ref_id = ?
             ORDER BY b.published_at DESC",
            'i',
            [(int) $itemId]
        );
    }

    private function resolveHref(array $row)
    {
        $type = $row['link_type'];
        if ($type === 'url') {
            return $row['url'] ?: null;
        }
        $id = (int) ($row['ref_id'] ?? 0);
        if ($id < 1) {
            return null;
        }
        if ($type === 'print') {
            $p = $this->fetchOne(
                'SELECT slug FROM askphotos_prints WHERE print_id = ? AND is_active = 1 AND deleted_at IS NULL',
                'i',
                [$id]
            );
            return $p ? BASE_URL . 'views/print.php?slug=' . rawurlencode($p['slug']) : null;
        }
        if ($type === 'portfolio') {
            $exists = $this->fetchOne('SELECT item_id FROM askphotos_portfolio WHERE item_id = ?', 'i', [$id]);
            return $exists ? BASE_URL . 'views/portfolio.php#work-' . $id : null;
        }
        if ($type === 'exhibition') {
            try {
                $exists = $this->fetchOne(
                    'SELECT exhibition_id FROM askphotos_exhibitions WHERE exhibition_id = ? AND is_active = 1',
                    'i',
                    [$id]
                );
                return $exists ? BASE_URL . 'views/exhibitions.php#exhibit-' . $id : null;
            } catch (Throwable $e) {
                return null;
            }
        }
        if ($type === 'behind') {
            $b = $this->fetchOne('SELECT slug FROM askphotos_behind WHERE behind_id = ? AND is_published = 1', 'i', [$id]);
            return $b ? BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($b['slug']) : null;
        }
        return null;
    }

    private function uniqueSlug($base)
    {
        $slug = $base !== '' ? $base : 'story';
        $n = 2;
        while ($this->fetchOne('SELECT 1 FROM askphotos_behind WHERE slug = ?', 's', [$slug])) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
