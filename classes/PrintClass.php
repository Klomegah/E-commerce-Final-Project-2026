<?php

require_once __DIR__ . '/../core/db_class.php';

class PrintClass extends Database
{
    private const LIST_SELECT = 'SELECT p.*, c.name AS collection_name, c.slug AS collection_slug,
            (SELECT MIN(v.price) FROM askphotos_print_variants v WHERE v.print_id = p.print_id AND v.is_active = 1) AS from_price
        FROM askphotos_prints p
        LEFT JOIN askphotos_collections c ON c.collection_id = p.collection_id';

    /* ---------- Collections ---------- */

    /** $scope: all | shop | portfolio */
    public function getCollections($scope = 'all')
    {
        $this->ensureCollectionScope();
        $where = '';
        if ($scope === 'shop') {
            $where = ' WHERE c.for_shop = 1';
        } elseif ($scope === 'portfolio') {
            $where = ' WHERE c.for_portfolio = 1';
        }
        return $this->fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM askphotos_prints p WHERE p.collection_id = c.collection_id AND p.is_active = 1 AND p.deleted_at IS NULL) AS print_count
             FROM askphotos_collections c' . $where . ' ORDER BY sort_order, name'
        );
    }

    public function getCollectionBySlug($slug, $scope = 'all')
    {
        $this->ensureCollectionScope();
        $sql = 'SELECT * FROM askphotos_collections WHERE slug = ?';
        if ($scope === 'shop') {
            $sql .= ' AND for_shop = 1';
        } elseif ($scope === 'portfolio') {
            $sql .= ' AND for_portfolio = 1';
        }
        return $this->fetchOne($sql, 's', [$slug]);
    }

    public function saveCollection($id, $name, $description, $forShop = true, $forPortfolio = true)
    {
        $this->ensureCollectionScope();
        $forShop = $forShop ? 1 : 0;
        $forPortfolio = $forPortfolio ? 1 : 0;
        if ($id > 0) {
            return $this->execute(
                'UPDATE askphotos_collections SET name = ?, description = ?, for_shop = ?, for_portfolio = ? WHERE collection_id = ?',
                'ssiii', [$name, $description, $forShop, $forPortfolio, (int) $id]
            );
        }
        $this->execute(
            'INSERT INTO askphotos_collections (name, slug, description, for_shop, for_portfolio) VALUES (?, ?, ?, ?, ?)',
            'sssii', [$name, $this->uniqueSlug('askphotos_collections', slugify($name)), $description, $forShop, $forPortfolio]
        );
        return $this->lastId();
    }

    private function ensureCollectionScope()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        foreach (['for_shop' => 'TINYINT(1) NOT NULL DEFAULT 1', 'for_portfolio' => 'TINYINT(1) NOT NULL DEFAULT 1'] as $col => $def) {
            $exists = $this->fetchOne(
                "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'askphotos_collections' AND COLUMN_NAME = ?",
                's',
                [$col]
            );
            if ($exists && (int) $exists['n'] === 0) {
                $this->conn->query("ALTER TABLE askphotos_collections ADD COLUMN `$col` $def");
            }
        }
    }

    /** Prints in the collection move to "no collection" (foreign key ON DELETE SET NULL). */
    public function deleteCollection($id)
    {
        return $this->execute('DELETE FROM askphotos_collections WHERE collection_id = ?', 'i', [(int) $id]);
    }

    /* ---------- Prints ---------- */

    /**
     * Shop listing. $sort: newest | price_asc | price_desc.
     */
    public function getShopPrints($collectionId = 0, $edition = '', $sort = 'newest', $search = '')
    {
        $where = ['p.is_active = 1', 'p.deleted_at IS NULL'];
        $types = '';
        $params = [];

        if ($collectionId > 0) {
            $where[] = 'p.collection_id = ?';
            $types .= 'i';
            $params[] = (int) $collectionId;
        }
        if (in_array($edition, ['open', 'limited'], true)) {
            $where[] = 'p.edition_type = ?';
            $types .= 's';
            $params[] = $edition;
        }
        if ($search !== '') {
            $where[] = 'p.title LIKE ?';
            $types .= 's';
            $params[] = '%' . $search . '%';
        }

        $order = [
            'price_asc' => 'from_price ASC',
            'price_desc' => 'from_price DESC',
        ][$sort] ?? 'p.created_at DESC, p.print_id DESC';

        return $this->fetchAll(self::LIST_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order, $types, $params);
    }

    public function getFeatured($limit = 4)
    {
        return $this->fetchAll(
            self::LIST_SELECT . ' WHERE p.is_active = 1 AND p.deleted_at IS NULL AND p.is_featured = 1 ORDER BY p.created_at DESC LIMIT ?',
            'i', [(int) $limit]
        );
    }

    public function getBySlug($slug)
    {
        return $this->fetchOne(self::LIST_SELECT . ' WHERE p.slug = ? AND p.is_active = 1 AND p.deleted_at IS NULL', 's', [$slug]);
    }

    public function getById($id)
    {
        return $this->fetchOne(self::LIST_SELECT . ' WHERE p.print_id = ?', 'i', [(int) $id]);
    }

    public function getRelated($printId, $collectionId, $limit = 3)
    {
        return $this->fetchAll(
            self::LIST_SELECT . ' WHERE p.is_active = 1 AND p.deleted_at IS NULL AND p.print_id <> ? AND p.collection_id <=> ? ORDER BY RAND() LIMIT ?',
            'iii', [(int) $printId, $collectionId === null ? null : (int) $collectionId, (int) $limit]
        );
    }

    public function getAllForAdmin($trashed = false)
    {
        $where = $trashed ? 'p.deleted_at IS NOT NULL' : 'p.deleted_at IS NULL';
        return $this->fetchAll(
            self::LIST_SELECT . " WHERE $where ORDER BY " . ($trashed ? 'p.deleted_at DESC' : 'p.is_active DESC, p.created_at DESC')
        );
    }

    public function trash($id)
    {
        return $this->execute(
            'UPDATE askphotos_prints SET deleted_at = UTC_TIMESTAMP(), is_active = 0 WHERE print_id = ? AND deleted_at IS NULL',
            'i',
            [(int) $id]
        );
    }

    public function restore($id)
    {
        return $this->execute(
            'UPDATE askphotos_prints SET deleted_at = NULL WHERE print_id = ? AND deleted_at IS NOT NULL',
            'i',
            [(int) $id]
        );
    }

    /** Permanent delete. Softcopy files stay if paid orders still reference them. */
    public function purge($id)
    {
        $print = $this->getById($id);
        if (!$print || empty($print['deleted_at'])) {
            return false;
        }
        $file = $print['softcopy_file'] ?? null;
        $this->execute('DELETE FROM askphotos_prints WHERE print_id = ?', 'i', [(int) $id]);
        if ($file) {
            $stillUsed = $this->fetchOne(
                'SELECT 1 AS n FROM askphotos_order_items WHERE softcopy_file = ? LIMIT 1',
                's',
                [$file]
            );
            if (!$stillUsed) {
                $path = ask_softcopy_path($file);
                if ($path && is_file($path)) {
                    @unlink($path);
                }
            }
        }
        return true;
    }

    public function setSoftcopyFile($id, $stored, $original)
    {
        return $this->execute(
            'UPDATE askphotos_prints SET softcopy_file = ?, softcopy_original = ? WHERE print_id = ?',
            'ssi',
            [$stored, $original, (int) $id]
        );
    }

    public function save($id, array $d)
    {
        $collectionId = $d['collection_id'] > 0 ? (int) $d['collection_id'] : null;
        $editionSize = $d['edition_type'] === 'limited' ? (int) $d['edition_size'] : null;

        if ($id > 0) {
            $this->execute(
                'UPDATE askphotos_prints SET collection_id = ?, title = ?, story = ?, location = ?, year_taken = ?,
                    edition_type = ?, edition_size = ?, is_featured = ?, is_active = ?
                 WHERE print_id = ?',
                'isssisiiii',
                [$collectionId, $d['title'], $d['story'], $d['location'], $d['year_taken'] ?: null,
                 $d['edition_type'], $editionSize, (int) $d['is_featured'], (int) $d['is_active'], (int) $id]
            );
            return (int) $id;
        }

        $this->execute(
            'INSERT INTO askphotos_prints (collection_id, title, slug, code, story, location, year_taken,
                edition_type, edition_size, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isssssisiii',
            [$collectionId, $d['title'], $this->uniqueSlug('askphotos_prints', slugify($d['title'])), 'NEW-' . bin2hex(random_bytes(6)),
             $d['story'], $d['location'], $d['year_taken'] ?: null, $d['edition_type'], $editionSize,
             (int) $d['is_featured'], (int) $d['is_active']]
        );
        $id = $this->lastId();
        $this->execute('UPDATE askphotos_prints SET code = ? WHERE print_id = ?', 'si', [print_code($id), $id]);
        return $id;
    }

    public function setImage($id, $filename, $orientation = null)
    {
        return $this->execute(
            'UPDATE askphotos_prints SET image = ?, orientation = COALESCE(?, orientation) WHERE print_id = ?',
            'ssi', [$filename, $orientation, (int) $id]
        );
    }

    /**
     * Reserves edition numbers for a limited print. Returns "7, 8" or false if sold out.
     * Must run inside a transaction.
     */
    public function claimEditions($printId, $qty)
    {
        $row = $this->fetchOne(
            'SELECT edition_type, edition_size, editions_sold FROM askphotos_prints WHERE print_id = ? FOR UPDATE',
            'i', [(int) $printId]
        );
        if (!$row || $row['edition_type'] !== 'limited') {
            return null;
        }
        $start = (int) $row['editions_sold'];
        if ($start + $qty > (int) $row['edition_size']) {
            return false;
        }
        $this->execute('UPDATE askphotos_prints SET editions_sold = editions_sold + ? WHERE print_id = ?', 'ii', [(int) $qty, (int) $printId]);

        $numbers = [];
        for ($i = 1; $i <= $qty; $i++) {
            $numbers[] = ($start + $i) . '/' . $row['edition_size'];
        }
        return implode(', ', $numbers);
    }

    /* ---------- Variants ---------- */

    public function getVariants($printId, $activeOnly = true)
    {
        return $this->fetchAll(
            'SELECT * FROM askphotos_print_variants WHERE print_id = ?' . ($activeOnly ? ' AND is_active = 1' : '') .
            " ORDER BY FIELD(medium, 'luster', 'canvas', 'acrylic', 'softcopy'),
                      FIELD(size_label, 'A1', 'A3', 'A4'), size_label, price",
            'i', [(int) $printId]
        );
    }

    /** Variant joined with its print, for the cart and checkout. */
    public function getVariant($variantId)
    {
        return $this->fetchOne(
            'SELECT v.*, p.title, p.slug, p.code, p.image, p.edition_type, p.edition_size, p.editions_sold,
                    p.is_active AS print_active, p.deleted_at, p.softcopy_file, p.softcopy_original
             FROM askphotos_print_variants v JOIN askphotos_prints p ON p.print_id = v.print_id
             WHERE v.variant_id = ?',
            'i', [(int) $variantId]
        );
    }

    /** Replaces a print's variants with the rows from the admin form. */
    public function replaceVariants($printId, array $rows)
    {
        $this->execute('UPDATE askphotos_print_variants SET is_active = 0 WHERE print_id = ?', 'i', [(int) $printId]);

        foreach ($rows as $r) {
            if (!empty($r['variant_id'])) {
                $this->execute(
                    'UPDATE askphotos_print_variants SET size_label = ?, medium = ?, price = ?, frame_price = 0, is_active = 1
                     WHERE variant_id = ? AND print_id = ?',
                    'ssdii', [$r['size_label'], $r['medium'], $r['price'], (int) $r['variant_id'], (int) $printId]
                );
            } else {
                $this->execute(
                    'INSERT INTO askphotos_print_variants (print_id, size_label, medium, price, frame_price) VALUES (?, ?, ?, ?, 0)',
                    'issd', [(int) $printId, $r['size_label'], $r['medium'], $r['price']]
                );
            }
        }
    }

    private function uniqueSlug($table, $base)
    {
        $slug = $base;
        $n = 2;
        while ($this->fetchOne("SELECT 1 FROM $table WHERE slug = ?", 's', [$slug])) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
