<?php

require_once __DIR__ . '/../core/db_class.php';

class ActivityClass extends Database
{
    public function add($userId, $userName, $area, $action, $subject, $ip)
    {
        $this->execute(
            'INSERT INTO askphotos_activity_log (user_id, user_name, area, action, subject, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'issssss',
            [
                $userId ?: null,
                $userName,
                $area,
                mb_substr($action, 0, 255),
                $subject !== null ? mb_substr($subject, 0, 255) : null,
                $ip,
                gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function search($userId, $area, $limit = 200)
    {
        $where = [];
        $types = '';
        $params = [];
        if ($userId > 0) {
            $where[] = 'user_id = ?';
            $types .= 'i';
            $params[] = (int) $userId;
        }
        if ($area !== '') {
            $where[] = 'area = ?';
            $types .= 's';
            $params[] = $area;
        }
        $types .= 'i';
        $params[] = (int) $limit;
        return $this->fetchAll(
            'SELECT * FROM askphotos_activity_log' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY log_id DESC LIMIT ?',
            $types, $params
        );
    }

    public function people()
    {
        return $this->fetchAll('SELECT DISTINCT user_id, user_name FROM askphotos_activity_log WHERE user_id IS NOT NULL ORDER BY user_name');
    }

    public function areas()
    {
        return array_column($this->fetchAll('SELECT DISTINCT area FROM askphotos_activity_log ORDER BY area'), 'area');
    }
}
