<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Pointed the CrownCare database class at this shop's credentials, including values read from the host environment.
 *
 * Independent thought and direction:
 * - The connection, the query helper, and the prepared statements come from the CrownCare database class. I repurposed them and kept them.
 * - I run MySQL on XAMPP locally and a separate MySQL on Railway. This file is what both use. I checked it when the live database looked offline.
 */

/*
 * Opens the MySQL connection shared by every model class.
 */

class Database
{
    protected $conn;

    private static $shared = null;

    public function __construct()
    {
        $this->conn = self::connection();
    }

    /** Shared mysqli handle (used by models and the DB session store). */
    public static function connection(): mysqli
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

        return self::$shared;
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
        $fromUrl = self::mysqlUrlParts();
        $host = self::envValue(['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST']) ?? ($fromUrl['host'] ?? null);
        if (is_string($host) && $host !== '') {
            if (!defined('DB_HOST')) {
                define('DB_HOST', $host);
            }
            if (!defined('DB_PORT')) {
                $port = self::envValue(['DB_PORT', 'MYSQLPORT', 'MYSQL_PORT']) ?? ($fromUrl['port'] ?? '3306');
                define('DB_PORT', (int) $port);
            }
            if (!defined('DB_USER')) {
                define('DB_USER', (string) (self::envValue(['DB_USER', 'MYSQLUSER', 'MYSQL_USER']) ?? ($fromUrl['user'] ?? '')));
            }
            if (!defined('DB_PASS')) {
                $pass = self::envRaw(['DB_PASS', 'MYSQLPASSWORD', 'MYSQL_PASSWORD']);
                if ($pass === null && isset($fromUrl['pass'])) {
                    $pass = $fromUrl['pass'];
                }
                define('DB_PASS', $pass ?? '');
            }
            if (!defined('DB_NAME')) {
                $name = self::envValue(['DB_NAME', 'MYSQLDATABASE', 'MYSQL_DATABASE']) ?? ($fromUrl['name'] ?? 'askphotos_db');
                define('DB_NAME', (string) $name);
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

    /** First non-empty environment variable. */
    private static function envValue(array $names): ?string
    {
        foreach ($names as $name) {
            $value = getenv($name);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }
        return null;
    }

    /** First environment variable that is set, including an empty password. */
    private static function envRaw(array $names): ?string
    {
        foreach ($names as $name) {
            $value = getenv($name);
            if ($value !== false) {
                return (string) $value;
            }
        }
        return null;
    }

    /** @return array{host?:string,port?:string,user?:string,pass?:string,name?:string} */
    private static function mysqlUrlParts(): array
    {
        $url = self::envValue(['MYSQL_URL', 'DATABASE_URL']);
        if ($url === null || !str_starts_with($url, 'mysql://')) {
            return [];
        }
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return [];
        }
        $name = isset($parts['path']) ? ltrim((string) $parts['path'], '/') : '';
        return [
            'host' => isset($parts['host']) ? rawurldecode((string) $parts['host']) : '',
            'port' => isset($parts['port']) ? (string) $parts['port'] : '3306',
            'user' => isset($parts['user']) ? rawurldecode((string) $parts['user']) : '',
            'pass' => isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '',
            'name' => $name !== '' ? rawurldecode($name) : 'askphotos_db',
        ];
    }
}
