<?php

/**
 * MySQL session store.
 * File sessions die on Railway/host restarts (ephemeral disk) and were signing
 * the admin out. Database sessions survive deploys and cold starts.
 */
class AskSessionHandler implements SessionHandlerInterface
{
    /** @var mysqli|null */
    private $db;

    /** @var bool */
    private $ready = false;

    public static function register()
    {
        $handler = new self();
        session_set_save_handler($handler, true);
    }

    private function conn()
    {
        if ($this->db instanceof mysqli) {
            return $this->db;
        }
        require_once __DIR__ . '/db_class.php';
        $this->db = Database::connection();
        $this->ensureTable();
        return $this->db;
    }

    private function ensureTable()
    {
        if ($this->ready || !($this->db instanceof mysqli)) {
            return;
        }
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS askphotos_sessions (
                id VARCHAR(128) NOT NULL PRIMARY KEY,
                data MEDIUMBLOB NOT NULL,
                last_active INT UNSIGNED NOT NULL,
                KEY idx_sessions_active (last_active)
            ) ENGINE=InnoDB"
        );
        $this->ready = true;
    }

    public function open($savePath, $sessionName): bool
    {
        try {
            $this->conn();
            return true;
        } catch (Throwable $e) {
            error_log('AskPhotos session open failed: ' . $e->getMessage());
            return false;
        }
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string
    {
        try {
            $db = $this->conn();
            $stmt = $db->prepare('SELECT data FROM askphotos_sessions WHERE id = ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $stmt->bind_param('s', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if (!$row || !isset($row['data'])) {
                return '';
            }
            return is_string($row['data']) ? $row['data'] : (string) $row['data'];
        } catch (Throwable $e) {
            error_log('AskPhotos session read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write($id, $data): bool
    {
        try {
            $db = $this->conn();
            $now = time();
            $stmt = $db->prepare(
                'INSERT INTO askphotos_sessions (id, data, last_active)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), last_active = VALUES(last_active)'
            );
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('ssi', $id, $data, $now);
            $ok = $stmt->execute();
            $stmt->close();
            return (bool) $ok;
        } catch (Throwable $e) {
            error_log('AskPhotos session write failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy($id): bool
    {
        try {
            $db = $this->conn();
            $stmt = $db->prepare('DELETE FROM askphotos_sessions WHERE id = ?');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('s', $id);
            $ok = $stmt->execute();
            $stmt->close();
            return (bool) $ok;
        } catch (Throwable $e) {
            error_log('AskPhotos session destroy failed: ' . $e->getMessage());
            return false;
        }
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime)
    {
        try {
            $db = $this->conn();
            $cutoff = time() - (int) $max_lifetime;
            $stmt = $db->prepare('DELETE FROM askphotos_sessions WHERE last_active < ?');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('i', $cutoff);
            $stmt->execute();
            $deleted = $stmt->affected_rows;
            $stmt->close();
            return $deleted;
        } catch (Throwable $e) {
            error_log('AskPhotos session gc failed: ' . $e->getMessage());
            return false;
        }
    }
}
