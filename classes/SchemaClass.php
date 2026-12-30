<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Adds missing columns and tables on the live database so an old install matches the current shop, including activation, Google id, country, and order city.
 *
 * Independent thought and direction:
 * - I had a stack of migrations and asked for one database the live site and localhost could share, instead of importing a new file every time.
 * - I removed softcopy. The patches had to drop that, not keep selling a file with the print.
 * - Existing customers stay activated. I did not want the activation rule to lock accounts that were already in use.
 */

require_once __DIR__ . '/../core/db_class.php';

/** Lightweight column/table patches for live DBs (no full reinstall). */
class SchemaClass extends Database
{
    public function ensureAll()
    {
        $this->addColumn('askphotos_customers', 'customer_country', "VARCHAR(80) DEFAULT NULL");
        $this->addColumn('askphotos_customers', 'marketing_opt_in', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn('askphotos_customers', 'google_id', 'VARCHAR(64) DEFAULT NULL');
        $this->addUniqueIndex('askphotos_customers', 'uq_customers_google_id', 'google_id');
        // Existing accounts stay usable; new email sign-ups start inactive until the link is opened.
        if ($this->addColumn('askphotos_customers', 'activated_at', 'DATETIME DEFAULT NULL')) {
            $this->conn->query(
                'UPDATE askphotos_customers
                 SET activated_at = COALESCE(created_at, NOW())
                 WHERE activated_at IS NULL'
            );
        }
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_account_activations (
                activation_id INT AUTO_INCREMENT PRIMARY KEY,
                customer_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_activation_customer (customer_id),
                KEY idx_activation_hash (token_hash)
            ) ENGINE=InnoDB"
        );
        $this->addColumn('askphotos_orders', 'ship_country', "VARCHAR(80) DEFAULT NULL");
        $this->addColumn('askphotos_orders', 'ship_city', "VARCHAR(100) DEFAULT NULL");
        $this->addColumn('askphotos_orders', 'currency', "CHAR(3) NOT NULL DEFAULT 'GHS'");
        $this->addColumn('askphotos_orders', 'total_ghs', 'DECIMAL(10,2) DEFAULT NULL');
        $this->addColumn('askphotos_bookings', 'currency', "CHAR(3) NOT NULL DEFAULT 'GHS'");
        $this->addColumn('askphotos_preset_sales', 'currency', "CHAR(3) NOT NULL DEFAULT 'GHS'");
        $this->addColumn('askphotos_presets', 'orientation', "VARCHAR(12) NOT NULL DEFAULT 'auto'");
        $this->addColumn('askphotos_prints', 'deleted_at', 'DATETIME DEFAULT NULL');
        // Drop unused fields the lecturer flagged (homepage uses on_homepage instead).
        $this->dropColumn('askphotos_prints', 'year_taken');
        $this->dropColumn('askphotos_prints', 'is_featured');
        $this->dropColumn('askphotos_portfolio', 'is_featured');
        // Keep live print codes as P1, P2, P3… (no zero padding).
        $this->conn->query(
            "UPDATE askphotos_prints SET code = CONCAT('P', print_id)
             WHERE code <> CONCAT('P', print_id)"
        );
        // No archive/live toggle in admin — saved items stay on the site.
        $this->conn->query('UPDATE askphotos_prints SET is_active = 1 WHERE deleted_at IS NULL AND is_active = 0');
        $this->conn->query('UPDATE askphotos_services SET is_active = 1 WHERE is_active = 0');
        $this->conn->query('UPDATE askphotos_print_mediums SET is_active = 1 WHERE is_active = 0');
        $this->conn->query('UPDATE askphotos_print_sizes SET is_active = 1 WHERE is_active = 0');
        $this->conn->query('UPDATE askphotos_exhibitions SET is_active = 1 WHERE is_active = 0');
        $this->conn->query('UPDATE askphotos_presets SET is_active = 1 WHERE is_active = 0');
        $this->addColumn('askphotos_portfolio', 'press_label', 'VARCHAR(160) DEFAULT NULL');
        $this->addColumn('askphotos_portfolio', 'press_url', 'VARCHAR(500) DEFAULT NULL');
        $this->addColumn('askphotos_portfolio', 'behind_id', 'INT DEFAULT NULL');
        if ($this->addColumn('askphotos_prints', 'on_homepage', 'TINYINT(1) NOT NULL DEFAULT 0')) {
            $this->conn->query(
                "UPDATE askphotos_prints SET on_homepage = 1
                 WHERE deleted_at IS NULL AND is_active = 1
                 ORDER BY created_at DESC, print_id DESC
                 LIMIT 4"
            );
        }
        if ($this->addColumn('askphotos_portfolio', 'on_homepage', 'TINYINT(1) NOT NULL DEFAULT 0')) {
            $this->conn->query(
                "UPDATE askphotos_portfolio SET on_homepage = 1
                 WHERE is_active = 1 AND image IS NOT NULL AND image <> ''
                 ORDER BY year_made DESC, sort_order, created_at DESC
                 LIMIT 4"
            );
        }
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_portfolio_frames (
                frame_id INT AUTO_INCREMENT PRIMARY KEY,
                item_id INT NOT NULL,
                image VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                KEY idx_frames_item (item_id, sort_order)
            ) ENGINE=InnoDB"
        );
        $unordered = $this->fetchOne(
            'SELECT COUNT(*) AS n FROM askphotos_portfolio WHERE sort_order = 0'
        );
        $total = $this->fetchOne('SELECT COUNT(*) AS n FROM askphotos_portfolio');
        if ($unordered && $total && (int) $unordered['n'] === (int) $total['n'] && (int) $total['n'] > 1) {
            $rows = $this->fetchAll(
                'SELECT item_id FROM askphotos_portfolio ORDER BY year_made DESC, sort_order, created_at DESC, item_id DESC'
            );
            foreach ($rows as $order => $row) {
                $this->execute(
                    'UPDATE askphotos_portfolio SET sort_order = ? WHERE item_id = ?',
                    'ii',
                    [(int) $order, (int) $row['item_id']]
                );
            }
        }
        /* Extra photographs were saved, but the cover stayed empty, so the work looked blank. */
        $this->conn->query(
            "UPDATE askphotos_portfolio w
             INNER JOIN (
                SELECT f.item_id, f.image
                FROM askphotos_portfolio_frames f
                INNER JOIN (
                    SELECT item_id, MIN(frame_id) AS frame_id
                    FROM askphotos_portfolio_frames
                    GROUP BY item_id
                ) first_frame ON first_frame.frame_id = f.frame_id
             ) pick ON pick.item_id = w.item_id
             SET w.image = pick.image
             WHERE w.image IS NULL OR w.image = ''"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_now_films (
                film_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(160) NOT NULL,
                description TEXT,
                youtube_url VARCHAR(500) NOT NULL,
                image VARCHAR(255) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                on_homepage TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $this->addColumn('askphotos_now_films', 'on_homepage', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn('askphotos_now_films', 'created_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_social_links (
                social_id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(60) NOT NULL,
                url VARCHAR(500) NOT NULL,
                icon_key VARCHAR(40) DEFAULT 'link',
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_wishlist (
                wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
                customer_id INT NOT NULL,
                print_id INT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_wish (customer_id, print_id),
                KEY idx_wish_customer (customer_id)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_password_resets (
                reset_id INT AUTO_INCREMENT PRIMARY KEY,
                customer_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_reset_customer (customer_id),
                KEY idx_reset_hash (token_hash)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_sessions (
                id VARCHAR(128) NOT NULL PRIMARY KEY,
                data MEDIUMBLOB NOT NULL,
                last_active INT UNSIGNED NOT NULL,
                KEY idx_sessions_active (last_active)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_admin_remember (
                selector CHAR(32) NOT NULL PRIMARY KEY,
                token_hash CHAR(64) NOT NULL,
                customer_id INT NOT NULL,
                expires_at INT UNSIGNED NOT NULL,
                KEY idx_admin_remember_customer (customer_id),
                KEY idx_admin_remember_expires (expires_at)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_hours (
                hour_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL DEFAULT 0,
                weekday TINYINT NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                KEY idx_hours (service_id, weekday)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_blocks (
                block_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL DEFAULT 0,
                block_date DATE NOT NULL,
                note VARCHAR(200) DEFAULT NULL,
                UNIQUE KEY uq_block (service_id, block_date)
            ) ENGINE=InnoDB"
        );
        /* Photos live here so Railway restarts cannot wipe them. */
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_media (
                filename VARCHAR(120) NOT NULL PRIMARY KEY,
                mime VARCHAR(40) NOT NULL,
                bytes LONGBLOB NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_booking_replies (
                reply_id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id INT NOT NULL,
                subject VARCHAR(200) NOT NULL,
                body TEXT NOT NULL,
                delivered TINYINT(1) NOT NULL DEFAULT 0,
                sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_booking_replies (booking_id)
            ) ENGINE=InnoDB"
        );
    }

    private function columnExists($table, $column)
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            'ss',
            [$table, $column]
        );
        return $exists && (int) $exists['n'] > 0;
    }

    private function addColumn($table, $column, $definition)
    {
        if ($this->columnExists($table, $column)) {
            return false;
        }
        $this->conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        return true;
    }

    private function dropColumn($table, $column)
    {
        if (!$this->columnExists($table, $column)) {
            return false;
        }
        $this->conn->query("ALTER TABLE `$table` DROP COLUMN `$column`");
        return true;
    }

    private function addUniqueIndex($table, $indexName, $column)
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?",
            'ss',
            [$table, $indexName]
        );
        if ($exists && (int) $exists['n'] === 0) {
            $this->conn->query(
                "ALTER TABLE `$table` ADD UNIQUE KEY `$indexName` (`$column`)"
            );
        }
    }
}
