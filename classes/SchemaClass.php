<?php

require_once __DIR__ . '/../core/db_class.php';

/** Lightweight column/table patches for live DBs (no full reinstall). */
class SchemaClass extends Database
{
    public function ensureAll()
    {
        $this->dropCategories();
        $this->addColumn('askphotos_customers', 'customer_country', "VARCHAR(80) DEFAULT NULL");
        $this->addColumn('askphotos_customers', 'marketing_opt_in', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn('askphotos_customers', 'google_id', 'VARCHAR(64) DEFAULT NULL');
        $this->addUniqueIndex('askphotos_customers', 'uq_customers_google_id', 'google_id');
        $this->addColumn('askphotos_orders', 'ship_country', "VARCHAR(80) DEFAULT NULL");
        $this->addColumn('askphotos_orders', 'ship_city', "VARCHAR(100) DEFAULT NULL");
        $this->addColumn('askphotos_prints', 'softcopy_file', 'VARCHAR(255) DEFAULT NULL');
        $this->addColumn('askphotos_prints', 'softcopy_original', 'VARCHAR(255) DEFAULT NULL');
        $this->addColumn('askphotos_prints', 'deleted_at', 'DATETIME DEFAULT NULL');
        $this->addColumn('askphotos_order_items', 'is_softcopy', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn('askphotos_order_items', 'download_token', 'CHAR(64) DEFAULT NULL');
        $this->addColumn('askphotos_order_items', 'download_count', 'INT NOT NULL DEFAULT 0');
        $this->addColumn('askphotos_order_items', 'softcopy_file', 'VARCHAR(255) DEFAULT NULL');
        $this->conn->query(
            "ALTER TABLE askphotos_print_variants
             MODIFY medium ENUM('luster','canvas','acrylic','softcopy') NOT NULL DEFAULT 'luster'"
        );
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
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_now_films (
                film_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(160) NOT NULL,
                description TEXT,
                youtube_url VARCHAR(500) NOT NULL,
                image VARCHAR(255) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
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
        $this->retireUnused();
    }

    /** Removes the old category list (also called collections) from an existing database. */
    public function dropCategories()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        foreach (['askphotos_prints', 'askphotos_portfolio'] as $table) {
            foreach (['collection_id', 'category_id'] as $column) {
                $this->dropForeignKeys($table, $column);
                $this->dropColumn($table, $column);
            }
        }
        $this->conn->query('DROP TABLE IF EXISTS askphotos_collections');
        $this->conn->query('DROP TABLE IF EXISTS askphotos_categories');
    }

    private function dropForeignKeys($table, $column)
    {
        if (!$this->tableExists($table)) {
            return;
        }
        $rows = $this->fetchAll(
            "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL",
            'ss',
            [$table, $column]
        );
        foreach ($rows as $row) {
            $name = $row['name'];
            $this->conn->query("ALTER TABLE `$table` DROP FOREIGN KEY `$name`");
        }
    }

    private function tableExists($table)
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            's',
            [$table]
        );
        return $exists && (int) $exists['n'] > 0;
    }

    /** Drops the old zone-fee shipping model and other columns the app no longer writes. */
    private function retireUnused()
    {
        if ($this->columnExists('askphotos_orders', 'area_name')) {
            $this->conn->query(
                "UPDATE askphotos_orders
                 SET ship_city = area_name
                 WHERE (ship_city IS NULL OR ship_city = '')
                   AND area_name IS NOT NULL AND area_name <> ''"
            );
        }
        foreach (['area_id', 'area_name', 'delivery_fee', 'carrier', 'tracking_number', 'admin_notes'] as $column) {
            $this->dropColumn('askphotos_orders', $column);
        }
        $this->dropColumn('askphotos_customers', 'customer_location');
        $this->dropColumn('askphotos_print_variants', 'frame_price');
        $this->conn->query('DROP TABLE IF EXISTS askphotos_delivery_areas');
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

    private function dropColumn($table, $column)
    {
        if ($this->columnExists($table, $column)) {
            $this->conn->query("ALTER TABLE `$table` DROP COLUMN `$column`");
        }
    }

    private function addColumn($table, $column, $definition)
    {
        if ($this->columnExists($table, $column)) {
            return false;
        }
        $this->conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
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
