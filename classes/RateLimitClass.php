<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Counts attempts for a key inside a time window, in its own table.
 *
 * Independent thought and direction:
 * - CrownCare already counted failed sign-ins on the customer. I kept that, and I added a separate limit for register, reset, and activation mail after Information Security.
 * - I set the customer session to end after 30 idle minutes and the admin session to stay. This class is the attempt counter that sits next to that.
 */

require_once __DIR__ . '/../core/db_class.php';

class RateLimitClass extends Database
{
    private function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_rate_limits (
                rate_key VARCHAR(120) NOT NULL,
                hits INT NOT NULL DEFAULT 1,
                window_start DATETIME NOT NULL,
                PRIMARY KEY (rate_key)
            ) ENGINE=InnoDB"
        );
    }

    public function allow($key, $max, $windowSeconds)
    {
        $this->ensureTable();
        $key = substr((string) $key, 0, 120);
        $row = $this->fetchOne(
            'SELECT hits, window_start FROM askphotos_rate_limits WHERE rate_key = ?',
            's',
            [$key]
        );
        $now = time();
        if (!$row) {
            $this->execute(
                'INSERT INTO askphotos_rate_limits (rate_key, hits, window_start) VALUES (?, 1, NOW())',
                's',
                [$key]
            );
            return true;
        }
        $start = strtotime($row['window_start']);
        if ($start === false || ($now - $start) > $windowSeconds) {
            $this->execute(
                'UPDATE askphotos_rate_limits SET hits = 1, window_start = NOW() WHERE rate_key = ?',
                's',
                [$key]
            );
            return true;
        }
        if ((int) $row['hits'] >= $max) {
            return false;
        }
        $this->execute(
            'UPDATE askphotos_rate_limits SET hits = hits + 1 WHERE rate_key = ?',
            's',
            [$key]
        );
        return true;
    }
}
