<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Stores an uploaded file's bytes in the database and serves them back by filename.
 *
 * Independent thought and direction:
 * - CrownCare kept images on disk. I kept that idea, but Railway clears the disk when the server restarts. After a reload, some of the uploads were gone.
 * - I wanted the photographs to still be there after a reload. This class is where they are stored. I checked it against prints that had gone missing on the live site.
 */

require_once __DIR__ . '/../core/db_class.php';

/** Uploaded images, kept in the database so a host restart does not erase them. */
class MediaClass extends Database
{
    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_media (
                filename VARCHAR(120) NOT NULL PRIMARY KEY,
                mime VARCHAR(40) NOT NULL,
                bytes LONGBLOB NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
    }

    public function put($filename, $mime, $bytes)
    {
        $this->ensureTable();
        @$this->conn->query('SET SESSION max_allowed_packet = 67108864');
        $stmt = $this->conn->prepare(
            'REPLACE INTO askphotos_media (filename, mime, bytes) VALUES (?, ?, ?)'
        );
        if (!$stmt) {
            return false;
        }
        $blob = null;
        $stmt->bind_param('ssb', $filename, $mime, $blob);
        $length = strlen($bytes);
        $offset = 0;
        while ($offset < $length) {
            $stmt->send_long_data(2, substr($bytes, $offset, 1048576));
            $offset += 1048576;
        }
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }

    public function get($filename)
    {
        $this->ensureTable();
        $stmt = $this->conn->prepare(
            'SELECT mime, bytes FROM askphotos_media WHERE filename = ? LIMIT 1'
        );
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('s', $filename);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    /** True when this filename is already kept in the database. */
    public function exists($filename)
    {
        $this->ensureTable();
        $name = basename((string) $filename);
        if ($name === '') {
            return false;
        }
        $row = $this->fetchOne(
            'SELECT 1 AS n FROM askphotos_media WHERE filename = ? LIMIT 1',
            's',
            [$name]
        );
        return (bool) $row;
    }

    public function namesWithPrefix($prefix)
    {
        $this->ensureTable();
        $prefix = (string) $prefix;
        if ($prefix === '') {
            return [];
        }
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%';
        $rows = $this->fetchAll(
            "SELECT filename FROM askphotos_media WHERE filename LIKE ? ESCAPE '\\\\'",
            's',
            [$like]
        );
        return array_column($rows, 'filename');
    }

    public function delete($filename)
    {
        $this->ensureTable();
        $name = basename((string) $filename);
        if ($name === '') {
            return false;
        }
        return $this->execute('DELETE FROM askphotos_media WHERE filename = ?', 's', [$name]);
    }

    /** True when a page, print, or story still points at this file. */
    public function stillUsed($filename)
    {
        $name = basename((string) $filename);
        if ($name === '') {
            return false;
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $name) . '%';
        $checks = [
            ["SELECT 1 AS n FROM askphotos_settings WHERE setting_value LIKE ? ESCAPE '\\\\' LIMIT 1", 's', [$like]],
            ['SELECT 1 AS n FROM askphotos_portfolio WHERE image = ? LIMIT 1', 's', [$name]],
            ['SELECT 1 AS n FROM askphotos_portfolio_frames WHERE image = ? LIMIT 1', 's', [$name]],
            ['SELECT 1 AS n FROM askphotos_prints WHERE image = ? LIMIT 1', 's', [$name]],
            ["SELECT 1 AS n FROM askphotos_behind WHERE cover_image = ? OR body_html LIKE ? ESCAPE '\\\\' LIMIT 1", 'ss', [$name, $like]],
            ['SELECT 1 AS n FROM askphotos_awards WHERE image = ? LIMIT 1', 's', [$name]],
            ['SELECT 1 AS n FROM askphotos_exhibitions WHERE image = ? LIMIT 1', 's', [$name]],
            ['SELECT 1 AS n FROM askphotos_credits WHERE image = ? LIMIT 1', 's', [$name]],
            ['SELECT 1 AS n FROM askphotos_now_films WHERE image = ? LIMIT 1', 's', [$name]],
        ];
        foreach ($checks as [$sql, $types, $params]) {
            try {
                if ($this->fetchOne($sql, $types, $params)) {
                    return true;
                }
            } catch (Throwable $e) {
                continue;
            }
        }
        return false;
    }
}
