/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Adds askphotos_print_sizes and askphotos_print_links to a database that already exists.
 *
 * Independent thought and direction:
 * - The CrownCare category list was repurposed and kept as print sizes. I started with A0 and A1, and I add the rest in admin.
 * - Delete on a size has to remove the row. I found a confirm button that left the size on the page.
 * - A print link is a real URL. I removed portfolio, shop, and exhibition as the only types this table was allowed to store.
 */
-- Section 1: print sizes catalog + Go deeper links.
-- Catalog is A0 and A1.

CREATE TABLE IF NOT EXISTS askphotos_print_sizes (
    size_id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(40) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_size_label (label)
) ENGINE=InnoDB;

INSERT IGNORE INTO askphotos_print_sizes (label, sort_order) VALUES
    ('A0', 1),
    ('A1', 2);

CREATE TABLE IF NOT EXISTS askphotos_print_links (
    link_id INT AUTO_INCREMENT PRIMARY KEY,
    print_id INT NOT NULL,
    link_type VARCHAR(40) NOT NULL DEFAULT 'url',
    label VARCHAR(200) NOT NULL,
    url VARCHAR(500) DEFAULT NULL,
    ref_id INT DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    KEY idx_print_links_print (print_id),
    CONSTRAINT fk_print_links_print FOREIGN KEY (print_id) REFERENCES askphotos_prints (print_id) ON DELETE CASCADE
) ENGINE=InnoDB;
