<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Preset catalogue plus a sale row: Paystack reference, mark paid, and count a download. The sale follows the CrownCare order-reference pattern.
 *
 * Independent thought and direction:
 * - Presets stay under the shop. I put them back there, and I removed softcopy prints so this is the only downloadable file.
 * - Nothing is marked paid, and a download is not counted, until Paystack checks the reference. I kept that from CrownCare.
 */

require_once __DIR__ . '/../core/db_class.php';

class PresetClass extends Database
{
    public function getActive()
    {
        return $this->fetchAll('SELECT * FROM askphotos_presets WHERE is_active = 1 ORDER BY created_at DESC');
    }

    public function getAll()
    {
        return $this->fetchAll(
            "SELECT p.*, (SELECT COUNT(*) FROM askphotos_preset_sales s WHERE s.preset_id = p.preset_id AND s.status = 'paid') AS sold
             FROM askphotos_presets p ORDER BY created_at DESC"
        );
    }

    public function getById($id)
    {
        return $this->fetchOne('SELECT * FROM askphotos_presets WHERE preset_id = ?', 'i', [(int) $id]);
    }

    public function getBySlug($slug)
    {
        return $this->fetchOne('SELECT * FROM askphotos_presets WHERE slug = ? AND is_active = 1', 's', [$slug]);
    }

    public function delete($id)
    {
        return $this->execute('DELETE FROM askphotos_presets WHERE preset_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        if ($id > 0) {
            $this->execute(
                'UPDATE askphotos_presets SET title = ?, summary = ?, description = ?, works_with = ?, orientation = ?, price = ?, is_active = ?
                 WHERE preset_id = ?',
                'sssssdii', [
                    $d['title'], $d['summary'], $d['description'], $d['works_with'], $d['orientation'],
                    $d['price'], $d['is_active'], (int) $id,
                ]
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_presets (code, title, slug, summary, description, works_with, orientation, price, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sssssssdi', [
                'NEW-' . bin2hex(random_bytes(3)), $d['title'], $this->uniqueSlug(slugify($d['title'])),
                $d['summary'], $d['description'], $d['works_with'], $d['orientation'], $d['price'], $d['is_active'],
            ]
        );
        $id = $this->lastId();
        $this->execute('UPDATE askphotos_presets SET code = ? WHERE preset_id = ?', 'si', [preset_code($id), $id]);
        return $id;
    }

    /** $column is image, after_image or file_name. */
    public function setFile($id, $column, $name, $original = null)
    {
        if (!in_array($column, ['image', 'after_image', 'file_name'], true)) {
            return 0;
        }
        if ($column === 'file_name') {
            return $this->execute('UPDATE askphotos_presets SET file_name = ?, file_original = ? WHERE preset_id = ?',
                'ssi', [$name, $original, (int) $id]);
        }
        return $this->execute("UPDATE askphotos_presets SET $column = ? WHERE preset_id = ?", 'si', [$name, (int) $id]);
    }

    /* ---------- Sales ---------- */

    public function createSale(array $s)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_preset_sales (preset_id, preset_title, customer_id, customer_name, customer_email, amount, currency, access_token)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'isissdss', [
                $s['preset_id'], $s['title'], $s['customer_id'] ?: null, $s['name'], $s['email'],
                $s['amount'], strtoupper((string) ($s['currency'] ?? 'GHS')), $s['token'],
            ]
        );
        return $this->lastId();
    }

    public function getSale($id)
    {
        return $this->fetchOne(
            'SELECT s.*, p.file_name, p.file_original, p.works_with, p.slug, p.image FROM askphotos_preset_sales s
             LEFT JOIN askphotos_presets p ON p.preset_id = s.preset_id WHERE s.sale_id = ?',
            'i', [(int) $id]
        );
    }

    public function setReference($id, $reference)
    {
        return $this->execute('UPDATE askphotos_preset_sales SET payment_reference = ? WHERE sale_id = ?', 'si', [$reference, (int) $id]);
    }

    public function lockByReference($reference)
    {
        return $this->fetchOne('SELECT * FROM askphotos_preset_sales WHERE payment_reference = ? FOR UPDATE', 's', [$reference]);
    }

    public function markPaid($id)
    {
        return $this->execute("UPDATE askphotos_preset_sales SET status = 'paid', paid_at = NOW() WHERE sale_id = ?", 'i', [(int) $id]);
    }

    public function markFailed($reference)
    {
        return $this->execute("UPDATE askphotos_preset_sales SET status = 'failed' WHERE payment_reference = ? AND status = 'pending'",
            's', [$reference]);
    }

    public function countDownload($id)
    {
        return $this->execute('UPDATE askphotos_preset_sales SET download_count = download_count + 1 WHERE sale_id = ?', 'i', [(int) $id]);
    }

    public function recentSales($limit = 50)
    {
        return $this->fetchAll(
            "SELECT * FROM askphotos_preset_sales WHERE status = 'paid' ORDER BY paid_at DESC LIMIT ?", 'i', [(int) $limit]
        );
    }

    public function salesForCustomer($customerId)
    {
        return $this->fetchAll(
            "SELECT * FROM askphotos_preset_sales WHERE customer_id = ? AND status = 'paid' ORDER BY paid_at DESC", 'i', [(int) $customerId]
        );
    }

    private function uniqueSlug($base)
    {
        $slug = $base;
        $n = 2;
        while ($this->fetchOne('SELECT 1 FROM askphotos_presets WHERE slug = ?', 's', [$slug])) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
