-- Admin activity log (who did what, when). Safe to run on live data.
CREATE TABLE IF NOT EXISTS askphotos_activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    user_name VARCHAR(100) DEFAULT NULL,
    area VARCHAR(40) NOT NULL,
    action VARCHAR(255) NOT NULL,
    subject VARCHAR(255) DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (created_at),
    INDEX (user_id)
) ENGINE=InnoDB;
