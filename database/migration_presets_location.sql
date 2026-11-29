-- Adds customer location and digital presets to an existing askphotos database.
-- Safe to run on live data: it only adds columns and tables.

ALTER TABLE askphotos_customers ADD COLUMN IF NOT EXISTS customer_location VARCHAR(100) DEFAULT NULL AFTER customer_phone;

CREATE TABLE IF NOT EXISTS askphotos_presets (
    preset_id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    summary VARCHAR(255) DEFAULT NULL,
    description TEXT,
    works_with VARCHAR(150) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    after_image VARCHAR(255) DEFAULT NULL,
    file_name VARCHAR(255) DEFAULT NULL,
    file_original VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_preset_sales (
    sale_id INT AUTO_INCREMENT PRIMARY KEY,
    preset_id INT DEFAULT NULL,
    preset_title VARCHAR(150) NOT NULL,
    customer_id INT DEFAULT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    payment_reference VARCHAR(80) DEFAULT NULL UNIQUE,
    access_token CHAR(64) NOT NULL,
    download_count INT NOT NULL DEFAULT 0,
    paid_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (preset_id) REFERENCES askphotos_presets(preset_id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES askphotos_customers(customer_id) ON DELETE SET NULL,
    INDEX (status)
) ENGINE=InnoDB;
