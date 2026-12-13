<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Save, list, delete, and reorder films. A link is expanded and checked as a general video URL.
 *
 * Independent thought and direction:
 * - CrownCare had no film page. I named this Narrating Our Waka and required any film link, after a YouTube-only check rejected a live stream.
 * - Order is up or down by number. I did not want drag-and-drop.
 */

require_once __DIR__ . '/../core/db_class.php';

/** Films listed on the Now page. The files stay on YouTube; this stores the link. */
class NowClass extends Database
{
    public function ensureTable()
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
    }

    public function sortMode()
    {
        $this->ensureTable();
        try {
            $row = $this->fetchOne(
                "SELECT setting_value FROM askphotos_settings WHERE setting_key = 'now_sort' LIMIT 1"
            );
        } catch (Throwable $e) {
            return 'newest';
        }
        $mode = $row['setting_value'] ?? 'newest';
        return in_array($mode, ['newest', 'oldest', 'custom'], true) ? $mode : 'newest';
    }

    public function getAll()
    {
        $this->ensureTable();
        $mode = $this->sortMode();
        if ($mode === 'oldest') {
            $order = 'created_at ASC, film_id ASC';
        } elseif ($mode === 'custom') {
            $order = 'sort_order ASC, film_id ASC';
        } else {
            $order = 'created_at DESC, film_id DESC';
        }
        return $this->fetchAll('SELECT * FROM askphotos_now_films ORDER BY ' . $order);
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_now_films WHERE film_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $onHome = (int) !empty($d['on_homepage']);
        $params = [
            $d['title'],
            $d['description'],
            $d['youtube_url'],
            (int) $d['sort_order'],
            (int) $d['is_active'],
            $onHome,
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_now_films
                 SET title = ?, description = ?, youtube_url = ?, sort_order = ?, is_active = ?, on_homepage = ?
                 WHERE film_id = ?',
                'sssiiii',
                $params
            );
            $saved = (int) $id;
        } else {
            $max = $this->fetchOne('SELECT COALESCE(MAX(sort_order), -1) AS n FROM askphotos_now_films');
            $params[3] = (int) ($max['n'] ?? -1) + 1;
            $this->execute(
                'INSERT INTO askphotos_now_films (title, description, youtube_url, sort_order, is_active, on_homepage)
                 VALUES (?, ?, ?, ?, ?, ?)',
                'sssiii',
                $params
            );
            $saved = $this->lastId();
        }
        /* Homepage shows two films; keep the newest homepage picks when more are marked. */
        if ($onHome && $saved > 0) {
            $homeRows = $this->fetchAll(
                'SELECT film_id FROM askphotos_now_films
                 WHERE on_homepage = 1
                 ORDER BY (film_id = ?) DESC, created_at DESC, film_id DESC',
                'i',
                [$saved]
            );
            if (count($homeRows) > 2) {
                foreach (array_slice($homeRows, 2) as $extra) {
                    $this->execute(
                        'UPDATE askphotos_now_films SET on_homepage = 0 WHERE film_id = ?',
                        'i',
                        [(int) $extra['film_id']]
                    );
                }
            }
        }
        return $saved;
    }

    public function setImage($id, $filename)
    {
        $this->ensureTable();
        $existing = $this->getById($id);
        $ok = $this->execute(
            'UPDATE askphotos_now_films SET image = ? WHERE film_id = ?',
            'si',
            [$filename ?: null, (int) $id]
        );
        if (!function_exists('ask_drop_previous_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_drop_previous_image(is_array($existing) ? ($existing['image'] ?? '') : '', $filename ?: '');
        return $ok;
    }

    /** Writes the order currently on screen into sort_order, so Chosen order starts there. */
    public function freezeCurrentOrder()
    {
        $this->ensureTable();
        foreach ($this->getAll() as $order => $row) {
            $this->execute(
                'UPDATE askphotos_now_films SET sort_order = ? WHERE film_id = ?',
                'ii',
                [(int) $order, (int) $row['film_id']]
            );
        }
    }

    /** Moves a film one step in the custom order. */
    public function move($id, $direction)
    {
        $this->ensureTable();
        $rows = $this->fetchAll('SELECT film_id FROM askphotos_now_films ORDER BY sort_order ASC, film_id ASC');
        $ids = array_map('intval', array_column($rows, 'film_id'));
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
        foreach ($ids as $order => $filmId) {
            $this->execute(
                'UPDATE askphotos_now_films SET sort_order = ? WHERE film_id = ?',
                'ii',
                [(int) $order, (int) $filmId]
            );
        }
    }

    public function delete($id)
    {
        $this->ensureTable();
        $existing = $this->getById($id);
        $ok = $this->execute('DELETE FROM askphotos_now_films WHERE film_id = ?', 'i', [(int) $id]);
        if (!function_exists('ask_forget_image')) {
            require_once __DIR__ . '/../core/helpers.php';
        }
        ask_forget_image(is_array($existing) ? ($existing['image'] ?? '') : '');
        return $ok;
    }
}
