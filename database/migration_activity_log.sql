/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Adds askphotos_activity_log: who, which area, what changed, and when.
 *
 * Independent thought and direction:
 * - I wanted a record of admin saves after so many live fixes, so a change could be traced without opening the tables by hand.
 * - Customer browsing is not stored here. The row is an admin action.
 * - Safe to run on the live database. It only adds the table. It does not replace her photographs or her orders.
 */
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
