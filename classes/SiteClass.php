<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - Reads and writes site settings: contact details, social URLs, homepage frames, and the studio timezone.
 *
 * Independent thought and direction:
 * - I supplied the Instagram, TikTok, Pinterest, YouTube, and LinkedIn destinations, and I rejected the placeholder icons.
 * - The homepage frames are her photographs, full bleed. The timezone stays Africa/Accra because bookings are in her time.
 */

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

    private const PORTFOLIO_SELECT = 'SELECT w.* FROM askphotos_portfolio w';

    public function getPortfolio($activeOnly = true)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->fetchAll(
            self::PORTFOLIO_SELECT . ($activeOnly ? ' WHERE w.is_active = 1' : '')
            . ' ORDER BY w.sort_order ASC, w.created_at DESC, w.item_id DESC'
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
            $d['client'],
            $d['year_made'] ?: null,
            $d['description'],
            $d['video_url'] ?: null,
            $d['press_label'] ?: null,
            $d['press_url'] ?: null,
            !empty($d['behind_id']) ? (int) $d['behind_id'] : null,
            (int) $d['is_active'],
            (int) !empty($d['on_homepage']),
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_portfolio SET title = ?, client = ?, year_made = ?, description = ?,
                    video_url = ?, press_label = ?, press_url = ?, behind_id = ?, is_active = ?, on_homepage = ? WHERE item_id = ?',
                'ssisssssiii', $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_portfolio (title, client, year_made, description, video_url, press_label, press_url, behind_id, is_active, on_homepage)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssisssssii', $params
        );
        $id = $this->lastId();
        $max = $this->fetchOne('SELECT COALESCE(MAX(sort_order), -1) AS n FROM askphotos_portfolio WHERE item_id <> ?', 'i', [$id]);
        $this->execute(
            'UPDATE askphotos_portfolio SET sort_order = ? WHERE item_id = ?',
            'ii',
            [(int) ($max['n'] ?? -1) + 1, $id]
        );
        return $id;
    }

    /** Moves a portfolio work one step in the order shown on the Images page. */
    public function movePortfolioItem($id, $direction)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $rows = $this->fetchAll('SELECT item_id FROM askphotos_portfolio ORDER BY sort_order ASC, created_at DESC, item_id DESC');
        $ids = array_map('intval', array_column($rows, 'item_id'));
        $index = array_search((int) $id, $ids, true);
        if ($index === false) {
            return;
        }
        $swap = $index + ((int) $direction < 0 ? -1 : 1);
        if ($swap < 0 || $swap >= count($ids)) {
            return;
        }
        $held = $ids[$index];
        $ids[$index] = $ids[$swap];
        $ids[$swap] = $held;
        foreach ($ids as $order => $itemId) {
            $this->execute(
                'UPDATE askphotos_portfolio SET sort_order = ? WHERE item_id = ?',
                'ii',
                [(int) $order, (int) $itemId]
            );
        }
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
        $existing = $this->fetchOne('SELECT image FROM askphotos_portfolio WHERE item_id = ?', 'i', [(int) $id]);
        $ok = $this->execute(
            'UPDATE askphotos_portfolio SET image = ?, orientation = COALESCE(?, orientation) WHERE item_id = ?',
            'ssi', [$filename, $orientation, (int) $id]
        );
        ask_drop_previous_image(is_array($existing) ? ($existing['image'] ?? '') : '', $filename ?: '');
        return $ok;
    }

    public function deletePortfolioItem($id)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $id = (int) $id;
        $item = $this->fetchOne('SELECT image FROM askphotos_portfolio WHERE item_id = ?', 'i', [$id]);
        $frames = $this->fetchAll('SELECT image FROM askphotos_portfolio_frames WHERE item_id = ?', 'i', [$id]);
        $this->execute('DELETE FROM askphotos_portfolio_frames WHERE item_id = ?', 'i', [$id]);
        $ok = $this->execute('DELETE FROM askphotos_portfolio WHERE item_id = ?', 'i', [$id]);
        ask_forget_image(is_array($item) ? ($item['image'] ?? '') : '');
        foreach ($frames as $frame) {
            ask_forget_image($frame['image'] ?? '');
        }
        return $ok;
    }

    /** Extra photographs that open with a portfolio poster. */
    public function portfolioFrames(array $ids)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $rows = $this->fetchAll(
            'SELECT * FROM askphotos_portfolio_frames WHERE item_id IN (' . implode(',', $ids) . ')
             ORDER BY sort_order, frame_id'
        );
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['item_id']][] = $row;
        }
        return $grouped;
    }

    public function getPortfolioFrames($itemId)
    {
        $grouped = $this->portfolioFrames([(int) $itemId]);
        return $grouped[(int) $itemId] ?? [];
    }

    public function addPortfolioFrame($itemId, $filename, $sortOrder = 0)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_portfolio_frames (item_id, image, sort_order) VALUES (?, ?, ?)',
            'isi',
            [(int) $itemId, $filename, (int) $sortOrder]
        );
        return $this->lastId();
    }

    public function deletePortfolioFrame($frameId, $itemId)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $frame = $this->fetchOne(
            'SELECT image FROM askphotos_portfolio_frames WHERE frame_id = ? AND item_id = ?',
            'ii',
            [(int) $frameId, (int) $itemId]
        );
        $ok = $this->execute(
            'DELETE FROM askphotos_portfolio_frames WHERE frame_id = ? AND item_id = ?',
            'ii',
            [(int) $frameId, (int) $itemId]
        );
        ask_forget_image(is_array($frame) ? ($frame['image'] ?? '') : '');
        return $ok;
    }
}
