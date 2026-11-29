-- ASK Photos shop database (askphotos_db).
-- Clean install: creates the database, tables and sample data.
-- Run in phpMyAdmin (Import) or: mysql -uroot < database/askphotos_db.sql
-- Sample admin: admin@askphotos.local / ChangeMe123!  (change after first sign-in)

DROP DATABASE IF EXISTS askphotos_db;
CREATE DATABASE askphotos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE askphotos_db;

CREATE TABLE askphotos_customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL UNIQUE,
    customer_pass VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(30) DEFAULT NULL,
    customer_location VARCHAR(100) DEFAULT NULL,
    customer_country VARCHAR(80) DEFAULT NULL,
    user_role TINYINT NOT NULL DEFAULT 2,
    marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
    google_id VARCHAR(64) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_customers_google_id (google_id)
) ENGINE=InnoDB;

CREATE TABLE askphotos_login_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE askphotos_collections (
    collection_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE askphotos_prints (
    print_id INT AUTO_INCREMENT PRIMARY KEY,
    collection_id INT DEFAULT NULL,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    code VARCHAR(30) NOT NULL UNIQUE,
    story TEXT,
    location VARCHAR(120) DEFAULT NULL,
    year_taken SMALLINT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    orientation ENUM('landscape','portrait','square') NOT NULL DEFAULT 'landscape',
    edition_type ENUM('open','limited') NOT NULL DEFAULT 'open',
    edition_size INT DEFAULT NULL,
    editions_sold INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (collection_id) REFERENCES askphotos_collections(collection_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row per size x medium. Frames are an add-on priced per variant.
CREATE TABLE askphotos_print_variants (
    variant_id INT AUTO_INCREMENT PRIMARY KEY,
    print_id INT NOT NULL,
    size_label VARCHAR(40) NOT NULL,
    medium VARCHAR(40) NOT NULL DEFAULT 'luster',
    price DECIMAL(10,2) NOT NULL,
    frame_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (print_id) REFERENCES askphotos_prints(print_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE askphotos_cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    variant_id INT NOT NULL,
    frame VARCHAR(20) NOT NULL DEFAULT 'none',
    qty INT NOT NULL DEFAULT 1,
    UNIQUE KEY (customer_id, variant_id, frame),
    FOREIGN KEY (customer_id) REFERENCES askphotos_customers(customer_id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES askphotos_print_variants(variant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE askphotos_delivery_areas (
    area_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE askphotos_orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    delivery_address TEXT NOT NULL,
    area_id INT DEFAULT NULL,
    area_name VARCHAR(100) DEFAULT NULL,
    ship_city VARCHAR(100) DEFAULT NULL,
    ship_country VARCHAR(80) DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    access_token CHAR(64) NOT NULL,
    payment_reference VARCHAR(80) DEFAULT NULL UNIQUE,
    paid_at DATETIME DEFAULT NULL,
    carrier VARCHAR(80) DEFAULT NULL,
    tracking_number VARCHAR(80) DEFAULT NULL,
    admin_notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES askphotos_customers(customer_id) ON DELETE SET NULL,
    INDEX (status)
) ENGINE=InnoDB;

-- Title, size and price are copied at checkout so later edits don't rewrite history.
CREATE TABLE askphotos_order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    print_id INT DEFAULT NULL,
    variant_id INT DEFAULT NULL,
    print_title VARCHAR(150) NOT NULL,
    print_code VARCHAR(30) NOT NULL,
    variant_label VARCHAR(120) NOT NULL,
    frame VARCHAR(20) NOT NULL DEFAULT 'none',
    unit_price DECIMAL(10,2) NOT NULL,
    qty INT NOT NULL,
    edition_numbers VARCHAR(100) DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES askphotos_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (print_id) REFERENCES askphotos_prints(print_id) ON DELETE SET NULL,
    FOREIGN KEY (variant_id) REFERENCES askphotos_print_variants(variant_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE askphotos_order_status_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    from_status VARCHAR(20) DEFAULT NULL,
    to_status VARCHAR(20) NOT NULL,
    note VARCHAR(255) DEFAULT NULL,
    changed_by INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES askphotos_orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- price_type 'fixed' = pay online now; 'enquiry' = Cianeh quotes and sends a payment link by hand.
CREATE TABLE askphotos_services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    summary VARCHAR(255) NOT NULL,
    description TEXT,
    detail_text VARCHAR(700) DEFAULT NULL,
    price_type ENUM('fixed','enquiry') NOT NULL DEFAULT 'enquiry',
    price DECIMAL(10,2) DEFAULT NULL,
    duration VARCHAR(60) DEFAULT NULL,
    includes TEXT,
    related_type VARCHAR(40) DEFAULT NULL,
    related_id INT DEFAULT NULL,
    related_url VARCHAR(500) DEFAULT NULL,
    is_consultation TINYINT(1) NOT NULL DEFAULT 0,
    consult_free_minutes INT NOT NULL DEFAULT 20,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE askphotos_bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT DEFAULT NULL,
    service_name VARCHAR(120) NOT NULL,
    customer_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    message TEXT,
    preferred_date DATE DEFAULT NULL,
    slot_id INT DEFAULT NULL,
    slot_starts_at DATETIME DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'enquiry',
    amount DECIMAL(10,2) DEFAULT NULL,
    amount_note VARCHAR(255) DEFAULT NULL,
    access_token CHAR(64) NOT NULL,
    payment_reference VARCHAR(80) DEFAULT NULL UNIQUE,
    payment_link_sent_at DATETIME DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    admin_notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES askphotos_services(service_id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES askphotos_customers(customer_id) ON DELETE SET NULL,
    INDEX (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- Sample data (placeholders until Cianeh supplies real work and prices)
-- ---------------------------------------------------------------------------

INSERT INTO askphotos_customers (customer_name, customer_email, customer_pass, user_role) VALUES
('Cianeh (Admin)', 'admin@askphotos.local', '$2y$10$V1dqqWk.oFDpShERd/ZCJe8A5vy5nO/CuwJ9C7qy/AhRJ4v7U1rgO', 1);

INSERT INTO askphotos_collections (name, slug, description, sort_order) VALUES
('Culture', 'culture', 'Festivals, markets and everyday rituals.', 3),
('Landscapes', 'landscapes', 'Coast, lagoon and land.', 2),
('Portraits', 'portraits', 'People met along the way.', 1),
('Film', 'film', 'Short documentary films.', 4);

INSERT INTO askphotos_prints (collection_id, title, slug, code, story, location, year_taken, orientation, edition_type, edition_size, is_featured) VALUES
(1, 'Makola, Midday', 'makola-midday', 'TMP-ACC1', 'Placeholder story. Traders at Makola market at the busiest hour of the day.', 'Makola, Accra', 2025, 'landscape', 'open', NULL, 1),
(1, 'Tro-tro Window', 'tro-tro-window', 'TMP-ACC2', 'Placeholder story. A passenger looking out on the Ring Road.', 'Accra', 2024, 'portrait', 'limited', 25, 1),
(2, 'Jamestown Nets', 'jamestown-nets', 'TMP-COA1', 'Placeholder story. Fishermen mending nets before dawn.', 'Jamestown, Accra', 2025, 'landscape', 'limited', 15, 1),
(2, 'Ada Estuary', 'ada-estuary', 'TMP-COA2', 'Placeholder story. Where the Volta meets the sea.', 'Ada Foah', 2023, 'landscape', 'open', NULL, 0),
(3, 'Auntie Esi', 'auntie-esi', 'TMP-POR1', 'Placeholder story. A kenkey seller in Osu.', 'Osu, Accra', 2024, 'portrait', 'open', NULL, 1),
(3, 'Chalewote Dancer', 'chalewote-dancer', 'TMP-POR2', 'Placeholder story. Chale Wote festival, 2024.', 'Jamestown, Accra', 2024, 'square', 'limited', 10, 0);

UPDATE askphotos_prints SET code = CONCAT('P', LPAD(print_id, 3, '0'));

INSERT INTO askphotos_print_variants (print_id, size_label, medium, price, frame_price)
SELECT p.print_id, v.size_label, v.medium, v.price, 0
FROM askphotos_prints p
CROSS JOIN (
    SELECT 'A4' AS size_label, 'luster' AS medium, 250.00 AS price UNION ALL
    SELECT 'A3', 'luster', 450.00 UNION ALL
    SELECT 'A1', 'luster', 900.00 UNION ALL
    SELECT 'A3', 'canvas', 650.00 UNION ALL
    SELECT 'A1', 'canvas', 1200.00 UNION ALL
    SELECT 'A3', 'acrylic', 950.00 UNION ALL
    SELECT 'A1', 'acrylic', 1800.00 UNION ALL
    SELECT 'A4', 'softcopy', 120.00 UNION ALL
    SELECT 'A3', 'softcopy', 180.00 UNION ALL
    SELECT 'A1', 'softcopy', 220.00
) v;

INSERT INTO askphotos_delivery_areas (name, fee) VALUES
('Pick up in Accra (free)', 0.00),
('Greater Accra', 40.00),
('Kumasi', 70.00),
('Takoradi / Cape Coast', 70.00),
('Rest of Ghana', 100.00);

INSERT INTO askphotos_services (name, slug, summary, description, price_type, price, duration, includes, sort_order) VALUES
('Portrait Session', 'portrait-session', 'A one-hour portrait session in Accra.', 'Placeholder. Outdoor or at your location within Accra.', 'fixed', 800.00, '1 hour', '10 edited photos\nOnline gallery\nOne location', 1),
('Event Coverage (half day)', 'event-half-day', 'Up to four hours of documentary-style coverage.', 'Placeholder. Launches, community events, small celebrations.', 'fixed', 2500.00, '4 hours', '60+ edited photos\nOnline gallery within 7 days', 2),
('Documentary Project', 'documentary-project', 'Long-form photo or film storytelling for NGOs and brands.', 'Placeholder. Scoped together; quoted after we talk.', 'enquiry', NULL, 'Quoted', 'Research and planning\nField production\nEdit and delivery', 3),
('AskPhotos / Creative Consultation', 'creative-consultation', 'Creative strategy for campaigns, exhibitions and publications.', 'First 20 minutes free; paid rate after that.', 'fixed', 350.00, '1 hour', 'Strategy notes\nFollow-up summary', 4),
('Creative Research', 'creative-research', 'Visual and archival research for projects, films and publications.', 'Placeholder. Scoped together; quoted after we talk.', 'enquiry', NULL, 'Quoted', NULL, 5);

UPDATE askphotos_services
SET detail_text = description, is_consultation = 1, consult_free_minutes = 20
WHERE slug = 'creative-consultation';

-- ---------------------------------------------------------------------------
-- Portfolio and site settings
-- ---------------------------------------------------------------------------

CREATE TABLE askphotos_portfolio (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    collection_id INT DEFAULT NULL,
    client VARCHAR(120) DEFAULT NULL,
    year_made SMALLINT DEFAULT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    press_label VARCHAR(160) DEFAULT NULL,
    press_url VARCHAR(500) DEFAULT NULL,
    orientation ENUM('landscape','portrait','square') NOT NULL DEFAULT 'landscape',
    sort_order INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (collection_id) REFERENCES askphotos_collections(collection_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE askphotos_settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB;

INSERT INTO askphotos_portfolio (title, collection_id, client, year_made, description, orientation, sort_order, is_featured) VALUES
('Salt Women of Ada', 2, 'Personal project', 2025, 'Placeholder. The women who harvest salt on the Songor lagoon.', 'landscape', 1, 1),
('Kayayei', 1, 'NGO commission', 2024, 'Placeholder. Head porters in Accra\'s markets.', 'portrait', 2, 0),
('Homowo', 1, 'Editorial', 2024, 'Placeholder. The Ga harvest festival in Jamestown.', 'landscape', 3, 1),
('Faces of Osu', 3, 'Personal project', 2023, 'Placeholder. A portrait series of neighbours.', 'square', 4, 0),
('Fishing at Dawn', 4, 'Short documentary', 2023, 'Placeholder. A 6-minute film on Jamestown fishermen.', 'landscape', 5, 1),
('Volta Morning', 2, 'Personal project', 2022, 'Placeholder.', 'landscape', 6, 0),
('Barber, Nima', 3, 'Personal project', 2022, 'Placeholder.', 'portrait', 7, 0),
('Chale Wote 2023', 1, 'Editorial', 2023, 'Placeholder.', 'landscape', 8, 0);

INSERT INTO askphotos_settings (setting_key, setting_value) VALUES
('hero_image', NULL),
('hero_label', 'Photography · Creative direction · Film'),
('hero_title', 'Dark skin and African stories,\ntold with Accra light.'),
('home_subtitle', 'Documentary photographer based in Accra'),
('home_slides', '[]'),
('footer_blurb', 'Documentary lifestyle photography, creative direction and film from Accra.'),
('press_names', 'The Guardian\nCondé Nast Traveler\nPhoto Vogue\nIt''s Nice That\nBritish Journal of Photography'),
('social_instagram', 'https://www.instagram.com/askphotos_/'),
('social_tiktok', ''),
('social_linkedin', '');

INSERT IGNORE INTO askphotos_settings (setting_key, setting_value) VALUES
('about_image', NULL),
('about_title', 'Hi, I''m Sianeh.'),
('about_body', 'I''m Sianeh A. Kpukuyou - Ask - a documentary lifestyle photographer, creative director and filmmaker based in Accra. My work celebrates dark skin and African stories in warm, sunlit frames.'),
('about_clients', 'WaterAid\nParamount\nTate Modern\nEl Anatsui\nBlack Women in Architecture'),
('home_subtitle', 'Documentary photographer based in Accra'),
('home_slides', '[]');

-- Digital presets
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

-- Admin activity log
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

-- Print sizes (A1 / A2 / A4 by default; admin can add more)
CREATE TABLE IF NOT EXISTS askphotos_print_sizes (
    size_id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(40) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_size_label (label)
) ENGINE=InnoDB;

INSERT IGNORE INTO askphotos_print_sizes (label, sort_order) VALUES
    ('A1', 1),
    ('A3', 2),
    ('A4', 3);

CREATE TABLE IF NOT EXISTS askphotos_print_mediums (
    medium_id INT AUTO_INCREMENT PRIMARY KEY,
    medium_key VARCHAR(40) NOT NULL,
    label VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_medium_key (medium_key)
) ENGINE=InnoDB;

INSERT IGNORE INTO askphotos_print_mediums (medium_key, label, sort_order) VALUES
    ('luster', 'Luster photo paper', 1),
    ('canvas', 'Canvas', 2),
    ('acrylic', 'Acrylic', 3),
    ('softcopy', 'Softcopy (digital download)', 4);

-- Go deeper links on print pages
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

-- Behind The Image (stories)
CREATE TABLE IF NOT EXISTS askphotos_behind (
    behind_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    excerpt VARCHAR(400) DEFAULT NULL,
    body_html MEDIUMTEXT,
    cover_image VARCHAR(255) DEFAULT NULL,
    theme VARCHAR(40) NOT NULL DEFAULT 'plaster',
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_behind_links (
    link_id INT AUTO_INCREMENT PRIMARY KEY,
    behind_id INT NOT NULL,
    link_type VARCHAR(40) NOT NULL DEFAULT 'url',
    label VARCHAR(200) NOT NULL,
    url VARCHAR(500) DEFAULT NULL,
    ref_id INT DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    KEY idx_behind_links (behind_id),
    CONSTRAINT fk_behind_links FOREIGN KEY (behind_id) REFERENCES askphotos_behind (behind_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_awards (
    award_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    body VARCHAR(200) NOT NULL,
    year_label VARCHAR(40) DEFAULT NULL,
    url VARCHAR(500) DEFAULT NULL,
    related_type VARCHAR(40) DEFAULT NULL,
    related_id INT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_service_slots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    capacity INT NOT NULL DEFAULT 1,
    booked_count INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_slots_service (service_id, starts_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO askphotos_settings (setting_key, setting_value) VALUES
('social_pinterest', ''),
('social_extra', ''),
('owner_timezone', 'Africa/Accra');
