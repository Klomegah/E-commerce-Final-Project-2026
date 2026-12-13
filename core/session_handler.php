<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Stores PHP sessions in a MySQL table instead of files on the host disk.
 *
 * Independent thought and direction:
 * - CrownCare used ordinary PHP sessions. On Railway those files disappear, and the admin was being signed out.
 * - I wanted the admin to stay signed in, and everyone else to end after 30 idle minutes. This handler is what makes that survive a restart.
 */

/**
 * MySQL session store.
 * File sessions die on Railway/host restarts (ephemeral disk). Database sessions
 * survive deploys. GC always keeps rows for at least ASK_ADMIN_SESSION_TTL so a
 * host default of 1440s cannot wipe an idle admin.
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
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS askphotos_admin_remember (
                selector CHAR(32) NOT NULL PRIMARY KEY,
                token_hash CHAR(64) NOT NULL,
                customer_id INT NOT NULL,
                expires_at INT UNSIGNED NOT NULL,
                KEY idx_admin_remember_customer (customer_id),
                KEY idx_admin_remember_expires (expires_at)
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
            /*
             * Hosts often ignore ini_set(session.gc_maxlifetime) and pass the
             * PHP default (1440s) into gc(). That was wiping idle admin sessions.
             * Always keep rows for at least one year.
             */
            $ttl = defined('ASK_ADMIN_SESSION_TTL') ? (int) ASK_ADMIN_SESSION_TTL : 31536000;
            $ttl = max($ttl, (int) $max_lifetime, 31536000);
            $cutoff = time() - $ttl;
            $stmt = $db->prepare('DELETE FROM askphotos_sessions WHERE last_active < ?');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('i', $cutoff);
            $stmt->execute();
            $deleted = $stmt->affected_rows;
            $stmt->close();

            $now = time();
            $clean = $db->prepare('DELETE FROM askphotos_admin_remember WHERE expires_at < ?');
            if ($clean) {
                $clean->bind_param('i', $now);
                $clean->execute();
                $clean->close();
            }

            return $deleted;
        } catch (Throwable $e) {
            error_log('AskPhotos session gc failed: ' . $e->getMessage());
            return false;
        }
    }
}
