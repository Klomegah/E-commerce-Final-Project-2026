<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare product class into prints: shop list, one print by id or slug, sizes, and delete.
 * - Added variants (size and medium), edition counts, and trash / restore / purge.
 *
 * Independent thought and direction:
 * - A print is the CrownCare product, repurposed and kept. I dropped collections, and I dropped the switch that hid a print from the site. If it is uploaded, it is on the site.
 * - I asked for a delete that actually changes the list, and for restore so the first click does not destroy the print.
 * - Price is size plus medium. That replaced CrownCare's one price per size.
 */

require_once __DIR__ . '/../core/db_class.php';

class PrintClass extends Database
{
    public function __construct()
    {
        parent::__construct();
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
    }

    private const LIST_SELECT = 'SELECT p.*,
            (SELECT MIN(v.price) FROM askphotos_print_variants v WHERE v.print_id = p.print_id AND v.is_active = 1) AS from_price
        FROM askphotos_prints p';

    /* ---------- Prints ---------- */

    /**
     * Shop listing. $sort: newest | price_asc | price_desc.
     */
    public function getShopPrints($edition = '', $sort = 'newest', $search = '')
    {
        $where = ['p.is_active = 1', 'p.deleted_at IS NULL'];
        $types = '';
        $params = [];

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

    public function getBySlug($slug)
    {
        return $this->fetchOne(self::LIST_SELECT . ' WHERE p.slug = ? AND p.is_active = 1 AND p.deleted_at IS NULL', 's', [$slug]);
    }

    public function getById($id)
    {
        return $this->fetchOne(self::LIST_SELECT . ' WHERE p.print_id = ?', 'i', [(int) $id]);
    }

    public function getRelated($printId, $limit = 3)
    {
        return $this->fetchAll(
            self::LIST_SELECT . ' WHERE p.is_active = 1 AND p.deleted_at IS NULL AND p.print_id <> ? ORDER BY RAND() LIMIT ?',
            'ii', [(int) $printId, (int) $limit]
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
            'UPDATE askphotos_prints SET deleted_at = NULL, is_active = 1 WHERE print_id = ? AND deleted_at IS NOT NULL',
            'i',
            [(int) $id]
        );
    }

    /** Permanent delete. */
    public function purge($id)
    {
        $print = $this->getById($id);
        if (!$print || empty($print['deleted_at'])) {
            return false;
        }
        $image = $print['image'] ?? null;
        $this->execute('DELETE FROM askphotos_prints WHERE print_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image($image);
        return true;
    }

    public function save($id, array $d)
    {
        $editionSize = $d['edition_type'] === 'limited' ? (int) $d['edition_size'] : null;

        if ($id > 0) {
            $this->execute(
                'UPDATE askphotos_prints SET title = ?, story = ?, location = ?,
                    edition_type = ?, edition_size = ?, is_active = ?, on_homepage = ?
                 WHERE print_id = ?',
                'ssssiiii',
                [$d['title'], $d['story'], $d['location'],
                 $d['edition_type'], $editionSize, (int) $d['is_active'],
                 (int) !empty($d['on_homepage']), (int) $id]
            );
            return (int) $id;
        }

        $this->execute(
            'INSERT INTO askphotos_prints (title, slug, code, story, location,
                edition_type, edition_size, is_active, on_homepage)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssiii',
            [$d['title'], $this->uniqueSlug('askphotos_prints', slugify($d['title'])), 'NEW-' . bin2hex(random_bytes(6)),
             $d['story'], $d['location'], $d['edition_type'], $editionSize,
             (int) $d['is_active'], (int) !empty($d['on_homepage'])]
        );
        $id = $this->lastId();
        $this->execute('UPDATE askphotos_prints SET code = ? WHERE print_id = ?', 'si', [print_code($id), $id]);
        return $id;
    }

    public function setImage($id, $filename, $orientation = null)
    {
        $existing = $this->fetchOne('SELECT image FROM askphotos_prints WHERE print_id = ?', 'i', [(int) $id]);
        $ok = $this->execute(
            'UPDATE askphotos_prints SET image = ?, orientation = COALESCE(?, orientation) WHERE print_id = ?',
            'ssi', [$filename, $orientation, (int) $id]
        );
        if (!function_exists('ask_drop_previous_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_drop_previous_image(is_array($existing) ? ($existing['image'] ?? '') : '', $filename ?: '');
        return $ok;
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
            " ORDER BY FIELD(medium, 'luster', 'canvas', 'acrylic'),
                      FIELD(size_label, 'A0', 'A1', 'A2', 'A3', 'A4', 'A5'), size_label, price",
            'i', [(int) $printId]
        );
    }

    /** Variant joined with its print, for the cart and checkout. */
    public function getVariant($variantId)
    {
        return $this->fetchOne(
            'SELECT v.*, p.title, p.slug, p.code, p.image, p.edition_type, p.edition_size, p.editions_sold,
                    p.is_active AS print_active, p.deleted_at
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
                    'UPDATE askphotos_print_variants SET size_label = ?, medium = ?, price = ?, is_active = 1
                     WHERE variant_id = ? AND print_id = ?',
                    'ssdii', [$r['size_label'], $r['medium'], $r['price'], (int) $r['variant_id'], (int) $printId]
                );
            } else {
                $this->execute(
                    'INSERT INTO askphotos_print_variants (print_id, size_label, medium, price) VALUES (?, ?, ?, ?)',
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
