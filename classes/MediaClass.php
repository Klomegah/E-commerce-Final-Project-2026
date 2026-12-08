<?php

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
}
