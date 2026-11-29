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
        return $this->fetchAll(
            self::PORTFOLIO_SELECT . ($activeOnly ? ' WHERE w.is_active = 1' : '')
            . ' ORDER BY w.year_made DESC, w.sort_order, w.created_at DESC'
        );
    }

    public function getPortfolioItem($id)
    {
        return $this->fetchOne(self::PORTFOLIO_SELECT . ' WHERE w.item_id = ?', 'i', [(int) $id]);
    }

    public function savePortfolioItem($id, array $d)
    {
        $params = [$d['title'], $d['collection_id'] ?: null, $d['client'], $d['year_made'] ?: null, $d['description'],
                   $d['video_url'] ?: null, (int) $d['is_featured'], (int) $d['is_active']];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_portfolio SET title = ?, collection_id = ?, client = ?, year_made = ?, description = ?,
                    video_url = ?, is_featured = ?, is_active = ? WHERE item_id = ?',
                'sisissiii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_portfolio (title, collection_id, client, year_made, description, video_url, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'sisissii', $params
        );
        return $this->lastId();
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
