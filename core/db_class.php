<?php

/*
 * Opens the MySQL connection shared by every model class.
 */

class Database
{
    protected $conn;

    private static $shared = null;

    public function __construct()
    {
        if (self::$shared === null) {
            self::loadCredentials();

            mysqli_report(MYSQLI_REPORT_OFF);
            $port = defined('DB_PORT') ? (int) DB_PORT : 3306;
            /* "localhost" uses the XAMPP socket. 127.0.0.1 would use TCP on port 3306. */
            self::$shared = self::openConnection($port);
            if (self::$shared->connect_errno) {
                $hosted = !in_array(DB_HOST, ['localhost', '127.0.0.1'], true);
                $hint = $hosted
                    ? 'The site is up, but it cannot reach the database. Check DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, and DB_SSL on the host.'
                    : 'Database is offline. Start MySQL in the XAMPP control panel, then reload this page.';
                if (function_exists('ask_is_ajax') && ask_is_ajax() && function_exists('ask_json')) {
                    ask_json(['ok' => false, 'message' => $hint], 503);
                }
                http_response_code(503);
                echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
                    . '<title>Database offline</title><style>body{font:16px/1.5 system-ui;max-width:36rem;margin:12vh auto;padding:0 20px;color:#1a1a1a}'
                    . 'h1{font-size:1.4rem}code{background:#f0eeea;padding:2px 6px}</style></head><body>'
                    . '<h1>Database offline</h1><p>' . htmlspecialchars($hint) . '</p>';
                if (!$hosted) {
                    echo '<p>Local login is <code>root</code> on <code>localhost</code>, database <code>askphotos_db</code>.</p>';
                }
                echo '</body></html>';
                exit;
            }
            self::$shared->set_charset('utf8mb4');
        }

        $this->conn = self::$shared;
    }

    /** Runs a prepared statement and returns all rows. */
    protected function fetchAll($sql, $types = '', array $params = [])
    {
        $stmt = $this->prepareOrFail($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /** First row, or false. */
    protected function fetchOne($sql, $types = '', array $params = [])
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? false;
    }

    /** INSERT/UPDATE/DELETE; returns affected rows. */
    protected function execute($sql, $types = '', array $params = [])
    {
        $stmt = $this->prepareOrFail($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    private function prepareOrFail($sql)
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Database query failed: ' . $this->conn->error);
        }
        return $stmt;
    }

    protected function lastId()
    {
        return (int) $this->conn->insert_id;
    }

    public function begin()
    {
        $this->conn->begin_transaction();
    }

    public function commit()
    {
        $this->conn->commit();
    }

    public function rollback()
    {
        $this->conn->rollback();
    }

    /** Hosting env vars win. Local XAMPP keeps core/db_cred.php. */
    private static function loadCredentials(): void
    {
        $host = getenv('DB_HOST');
        if (is_string($host) && $host !== '') {
            if (!defined('DB_HOST')) {
                define('DB_HOST', $host);
            }
            if (!defined('DB_PORT')) {
                define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
            }
            if (!defined('DB_USER')) {
                define('DB_USER', (string) getenv('DB_USER'));
            }
            if (!defined('DB_PASS')) {
                $pass = getenv('DB_PASS');
                define('DB_PASS', $pass === false ? '' : (string) $pass);
            }
            if (!defined('DB_NAME')) {
                define('DB_NAME', (string) (getenv('DB_NAME') ?: 'askphotos_db'));
            }
            if (!defined('DB_SSL')) {
                $ssl = strtolower((string) getenv('DB_SSL'));
                define('DB_SSL', in_array($ssl, ['1', 'true', 'yes', 'require'], true));
            }
            return;
        }

        $credFile = __DIR__ . '/db_cred.php';
        if (!is_file($credFile)) {
            $credFile = __DIR__ . '/db_cred_example.php';
        }
        require_once $credFile;
        if (!defined('DB_SSL')) {
            define('DB_SSL', false);
        }
    }

    private static function openConnection(int $port): mysqli
    {
        if (defined('DB_SSL') && DB_SSL) {
            $mysqli = mysqli_init();
            $mysqli->ssl_set(null, null, null, null, null);
            $flags = MYSQLI_CLIENT_SSL;
            if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
            }
            @$mysqli->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, $port, null, $flags);
            return $mysqli;
        }

        return @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $port);
    }
}
