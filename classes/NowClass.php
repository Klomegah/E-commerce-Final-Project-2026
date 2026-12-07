<?php

require_once __DIR__ . '/../core/db_class.php';

/** Films listed on the Now page. The files stay on YouTube; this stores the link. */
class NowClass extends Database
{
    public function ensureTable()
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
    }

    public function getAll($activeOnly = false)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_now_films';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return $this->fetchAll($sql . ' ORDER BY sort_order, film_id DESC');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_now_films WHERE film_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        $this->ensureTable();
        $params = [
            $d['title'],
            $d['description'],
            $d['youtube_url'],
            (int) $d['sort_order'],
            (int) $d['is_active'],
        ];
        if ($id > 0) {
            $params[] = (int) $id;
            $this->execute(
                'UPDATE askphotos_now_films
                 SET title = ?, description = ?, youtube_url = ?, sort_order = ?, is_active = ?
                 WHERE film_id = ?',
                'sssiii',
                $params
            );
            return (int) $id;
        }
        $this->execute(
            'INSERT INTO askphotos_now_films (title, description, youtube_url, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?)',
            'sssii',
            $params
        );
        return $this->lastId();
    }

    public function setImage($id, $filename)
    {
        $this->ensureTable();
        return $this->execute(
            'UPDATE askphotos_now_films SET image = ? WHERE film_id = ?',
            'si',
            [$filename ?: null, (int) $id]
        );
    }

    public function delete($id)
    {
        $this->ensureTable();
        return $this->execute('DELETE FROM askphotos_now_films WHERE film_id = ?', 'i', [(int) $id]);
    }
}
