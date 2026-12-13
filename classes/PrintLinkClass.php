<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Stores the links attached to one print and turns each row into a URL.
 *
 * Independent thought and direction:
 * - I did not want the only choices to be "connect to a portfolio, a shop print, or an exhibition." A print can carry a real link.
 * - The link list is replaced as a set when the print is saved, so an old link does not linger after I remove it.
 */

require_once __DIR__ . '/../core/db_class.php';

class PrintLinkClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_print_links (
                link_id INT AUTO_INCREMENT PRIMARY KEY,
                print_id INT NOT NULL,
                link_type VARCHAR(40) NOT NULL DEFAULT 'url',
                label VARCHAR(200) NOT NULL,
                url VARCHAR(500) DEFAULT NULL,
                ref_id INT DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                KEY idx_print_links_print (print_id)
            ) ENGINE=InnoDB"
        );
    }

    public function getForPrint($printId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            'SELECT * FROM askphotos_print_links WHERE print_id = ? ORDER BY sort_order ASC, link_id ASC',
            'i', [(int) $printId]
        );
    }

    /** Public links with resolved hrefs (skips broken refs). */
    public function getResolvedForPrint($printId)
    {
        $out = [];
        foreach ($this->getForPrint($printId) as $row) {
            $href = $this->resolveHref($row);
            if ($href === null || $href === '') {
                continue;
            }
            $out[] = [
                'label' => $row['label'],
                'href' => $href,
                'link_type' => $row['link_type'],
                'external' => $row['link_type'] === 'url',
            ];
        }
        return $out;
    }

    public function replaceForPrint($printId, array $rows)
    {
        $this->ensureTable();
        $this->execute('DELETE FROM askphotos_print_links WHERE print_id = ?', 'i', [(int) $printId]);
        $order = 0;
        foreach ($rows as $r) {
            $type = $r['link_type'] ?? 'url';
            if (!isset(PRINT_LINK_TYPES[$type])) {
                continue;
            }
            $label = trim($r['label'] ?? '');
            $url = trim($r['url'] ?? '');
            $refId = (int) ($r['ref_id'] ?? 0);
            if ($label === '') {
                continue;
            }
            if ($type === 'url') {
                if ($url === '' || !preg_match('#^https?://#i', $url)) {
                    continue;
                }
                $refId = 0;
            } elseif ($refId < 1) {
                continue;
            } else {
                $url = null;
            }
            $this->execute(
                'INSERT INTO askphotos_print_links (print_id, link_type, label, url, ref_id, sort_order) VALUES (?, ?, ?, ?, ?, ?)',
                'isssii',
                [(int) $printId, $type, $label, $url, $refId ?: null, $order++]
            );
        }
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
            $p = $this->fetchOne('SELECT slug FROM askphotos_prints WHERE print_id = ? AND is_active = 1', 'i', [$id]);
            return $p ? BASE_URL . 'views/print.php?slug=' . rawurlencode($p['slug']) : null;
        }
        if ($type === 'portfolio') {
            $exists = $this->fetchOne('SELECT item_id FROM askphotos_portfolio WHERE item_id = ?', 'i', [$id]);
            return $exists ? BASE_URL . 'views/portfolio.php#work-' . $id : null;
        }
        if ($type === 'exhibition') {
            $exists = $this->fetchOne(
                "SELECT exhibition_id FROM askphotos_exhibitions WHERE exhibition_id = ? AND is_active = 1",
                'i',
                [$id]
            );
            return $exists ? BASE_URL . 'views/exhibitions.php#exhibit-' . $id : null;
        }
        if ($type === 'behind') {
            /* Behind The Image public routes arrive in Portfolio section. */
            try {
                $rowB = $this->fetchOne('SELECT slug FROM askphotos_behind WHERE behind_id = ? AND is_published = 1', 'i', [$id]);
                return $rowB ? BASE_URL . 'views/behind_post.php?slug=' . rawurlencode($rowB['slug']) : null;
            } catch (Throwable $e) {
                return null;
            }
        }
        return null;
    }
}
