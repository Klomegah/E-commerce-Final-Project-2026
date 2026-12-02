<?php

require_once __DIR__ . '/../core/db_class.php';

/* Portfolio items and editable site settings (hero photo and text). */
class SiteClass extends Database
{
    public function getSettings()
    {
        $rows = $this->fetchAll('SELECT setting_key, setting_value FROM askphotos_settings');
        return array_column($rows, 'setting_value', 'setting_key');
    }

    public function setSetting($key, $value)
    {
        return $this->execute(
            'INSERT INTO askphotos_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            'ss', [$key, $value]
        );
    }

    private const PORTFOLIO_SELECT = 'SELECT w.*, c.name AS category, c.slug AS category_slug
        FROM askphotos_portfolio w LEFT JOIN askphotos_collections c ON c.collection_id = w.collection_id';

    public function getPortfolio($activeOnly = true)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->fetchAll(
            self::PORTFOLIO_SELECT . ($activeOnly ? ' WHERE w.is_active = 1' : '')
            . ' ORDER BY w.year_made DESC, w.sort_order, w.created_at DESC'
        );
    }

    public function getPortfolioItem($id)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->fetchOne(self::PORTFOLIO_SELECT . ' WHERE w.item_id = ?', 'i', [(int) $id]);
    }

    public function savePortfolioItem($id, array $d)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $params = [
            $d['title'],
            $d['collection_id'] ?: null,
            $d['client'],
            $d['year_made'] ?: null,
            $d['description'],
            $d['video_url'] ?: null,
            $d['press_label'] ?: null,
            $d['press_url'] ?: null,
            !empty($d['behind_id']) ? (int) $d['behind_id'] : null,
            (int) $d['is_featured'],
            (int) $d['is_active'],
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_portfolio SET title = ?, collection_id = ?, client = ?, year_made = ?, description = ?,
                    video_url = ?, press_label = ?, press_url = ?, behind_id = ?, is_featured = ?, is_active = ? WHERE item_id = ?',
                'sisissssiiii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_portfolio (title, collection_id, client, year_made, description, video_url, press_label, press_url, behind_id, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sisissssiii', $params
        );
        return $this->lastId();
    }

    /** One story belongs to one portfolio piece. Passing 0 clears it. */
    public function attachStory($storyId, $itemId)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $storyId = (int) $storyId;
        $itemId = (int) $itemId;
        $this->execute('UPDATE askphotos_portfolio SET behind_id = NULL WHERE behind_id = ?', 'i', [$storyId]);
        if ($itemId > 0) {
            $this->execute('UPDATE askphotos_portfolio SET behind_id = ? WHERE item_id = ?', 'ii', [$storyId, $itemId]);
        }
    }

    public function setPortfolioImage($id, $filename, $orientation = null)
    {
        return $this->execute(
            'UPDATE askphotos_portfolio SET image = ?, orientation = COALESCE(?, orientation) WHERE item_id = ?',
            'ssi', [$filename, $orientation, (int) $id]
        );
    }

    public function deletePortfolioItem($id)
    {
        return $this->execute('DELETE FROM askphotos_portfolio WHERE item_id = ?', 'i', [(int) $id]);
    }
}
