/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The full install script: customers, prints, cart, orders, bookings, presets, stories, films, and the sample rows.
 *
 * Independent thought and direction:
 * - Customers, failed sign-ins, the cart, orders, and order status are the CrownCare tables. I repurposed them and kept them. A print is the CrownCare product. Sizes used to be its categories.
 * - I asked for one database the live site and localhost could share, after too many separate migration files.
 * - Country is on the customer and the order because the price follows the country. Activation is on the customer because the lecturer required register, then activate, then log in.
 * - Softcopy is not a column. I removed that product. Presets are the download. Sessions are in this database so a restart does not sign the admin out.
 * - Rows I typed on localhost stay on my machine. This script builds the tables. It is not a copy of her live photographs or her customers.
 */
-- ASK Photos shop database (askphotos_db).
-- Clean install: creates the database, tables and sample data.
-- Run in phpMyAdmin (Import) or: mysql -uroot < database/askphotos_db.sql

DROP DATABASE IF EXISTS askphotos_db;
CREATE DATABASE askphotos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE askphotos_db;

CREATE TABLE askphotos_customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL UNIQUE,
    customer_pass VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(30) DEFAULT NULL,
    customer_country VARCHAR(80) DEFAULT NULL,
    user_role TINYINT NOT NULL DEFAULT 2,
    marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
    google_id VARCHAR(64) DEFAULT NULL,
    activated_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_customers_google_id (google_id)
) ENGINE=InnoDB;

CREATE TABLE askphotos_account_activations (
    activation_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activation_customer (customer_id),
    KEY idx_activation_hash (token_hash)
) ENGINE=InnoDB;

CREATE TABLE askphotos_login_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMBLOB NOT NULL,
    last_active INT UNSIGNED NOT NULL,
    KEY idx_sessions_active (last_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS askphotos_admin_remember (
    selector CHAR(32) NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL,
    customer_id INT NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    KEY idx_admin_remember_customer (customer_id),
    KEY idx_admin_remember_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE askphotos_prints (
    print_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    code VARCHAR(30) NOT NULL UNIQUE,
    story TEXT,
    location VARCHAR(120) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    orientation ENUM('landscape','portrait','square') NOT NULL DEFAULT 'landscape',
    edition_type ENUM('open','limited') NOT NULL DEFAULT 'open',
    edition_size INT DEFAULT NULL,
    editions_sold INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    on_homepage TINYINT(1) NOT NULL DEFAULT 0,
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per size and medium. The admin sets these prices per print.
CREATE TABLE askphotos_print_variants (
    variant_id INT AUTO_INCREMENT PRIMARY KEY,
    print_id INT NOT NULL,
    size_label VARCHAR(40) NOT NULL,
    medium VARCHAR(40) NOT NULL DEFAULT 'luster',
    price DECIMAL(10,2) NOT NULL,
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

CREATE TABLE askphotos_orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    delivery_address TEXT NOT NULL,
    ship_city VARCHAR(100) DEFAULT NULL,
    ship_country VARCHAR(80) DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'GHS',
    total_ghs DECIMAL(10,2) DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    access_token CHAR(64) NOT NULL,
    payment_reference VARCHAR(80) DEFAULT NULL UNIQUE,
    paid_at DATETIME DEFAULT NULL,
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
    detail_text TEXT DEFAULT NULL,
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
    currency CHAR(3) NOT NULL DEFAULT 'GHS',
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

CREATE TABLE askphotos_booking_replies (
    reply_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    delivered TINYINT(1) NOT NULL DEFAULT 0,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES askphotos_bookings(booking_id) ON DELETE CASCADE,
    INDEX (booking_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- Sample data (placeholders until Cianeh supplies real work and prices)
-- ---------------------------------------------------------------------------

INSERT INTO askphotos_customers (customer_name, customer_email, customer_pass, user_role, activated_at) VALUES
('Cianeh (Admin)', 'admin@askphotos.local', '$2y$10$V1dqqWk.oFDpShERd/ZCJe8A5vy5nO/CuwJ9C7qy/AhRJ4v7U1rgO', 1, NOW());

INSERT INTO askphotos_prints (title, slug, code, story, location, orientation, edition_type, edition_size, on_homepage) VALUES
('Makola, Midday', 'makola-midday', 'TMP-ACC1', 'Placeholder story. Traders at Makola market at the busiest hour of the day.', 'Makola, Accra', 'landscape', 'open', NULL, 1),
('Tro-tro Window', 'tro-tro-window', 'TMP-ACC2', 'Placeholder story. A passenger looking out on the Ring Road.', 'Accra', 'portrait', 'limited', 25, 1),
('Jamestown Nets', 'jamestown-nets', 'TMP-COA1', 'Placeholder story. Fishermen mending nets before dawn.', 'Jamestown, Accra', 'landscape', 'limited', 15, 1),
('Ada Estuary', 'ada-estuary', 'TMP-COA2', 'Placeholder story. Where the Volta meets the sea.', 'Ada Foah', 'landscape', 'open', NULL, 0),
('Auntie Esi', 'auntie-esi', 'TMP-POR1', 'Placeholder story. A kenkey seller in Osu.', 'Osu, Accra', 'portrait', 'open', NULL, 1),
('Chalewote Dancer', 'chalewote-dancer', 'TMP-POR2', 'Placeholder story. Chale Wote festival, 2024.', 'Jamestown, Accra', 'square', 'limited', 10, 0);

UPDATE askphotos_prints SET code = CONCAT('P', print_id);

INSERT INTO askphotos_services (name, slug, summary, description, detail_text, price_type, price, duration, includes, sort_order) VALUES
('Portrait Session', 'portrait-session', 'Directed photographs of a person, made for likeness and presence.', 'A portrait session is a directed sitting: photographs of a person made with the intention of showing who they are. The concern is likeness, character, and presence.', 'A portrait session is a directed sitting: photographs of a person made with the intention of showing who they are. The concern is likeness, character, and presence.', 'fixed', 800.00, '1 hour', '10 edited photos\nOnline gallery\nOne location', 1),
('Event Coverage (half day)', 'event-half-day', 'Documentary photographs of a live occasion.', 'Event coverage is the documentary photography of a live occasion. It is an observational record of the people, the setting, and what takes place, made as the event happens.', 'Event coverage is the documentary photography of a live occasion. It is an observational record of the people, the setting, and what takes place, made as the event happens.', 'fixed', 2500.00, '4 hours', '60+ edited photos\nOnline gallery within 7 days', 2),
('Documentary Project', 'documentary-project', 'A long-form photo or film story for an organisation or a brand.', 'A documentary project is a long-form work of nonfiction for an organisation or a brand. In photographs or on film, it follows real people, places, and events, and gives that subject a sustained account.', 'A documentary project is a long-form work of nonfiction for an organisation or a brand. In photographs or on film, it follows real people, places, and events, and gives that subject a sustained account.', 'enquiry', NULL, 'Quoted', 'Research and planning\nField production\nEdit and delivery', 3),
('Creative Consulting', 'creative-consulting', 'Direction for a campaign, an exhibition, or a publication.', 'Creative consulting is direction for a campaign, an exhibition, or a publication. It sets the concept and the art direction: what the work should communicate, and how it should look.', 'Creative consulting is direction for a campaign, an exhibition, or a publication. It sets the concept and the art direction: what the work should communicate, and how it should look.', 'fixed', 350.00, '1 hour', 'Strategy notes\nFollow-up summary', 4),
('Creative Research', 'creative-research', 'Visual and archival research for a film, a publication, or a campaign.', 'Creative research is visual and archival research: finding and selecting the photographs, archival material, and references that give a film, a publication, or a campaign its visual position.', 'Creative research is visual and archival research: finding and selecting the photographs, archival material, and references that give a film, a publication, or a campaign its visual position.', 'enquiry', NULL, 'Quoted', NULL, 5);

UPDATE askphotos_services
SET is_consultation = 1, consult_free_minutes = 20
WHERE slug = 'creative-consulting';

-- ---------------------------------------------------------------------------
-- Portfolio and site settings
-- ---------------------------------------------------------------------------

CREATE TABLE askphotos_portfolio (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    client VARCHAR(120) DEFAULT NULL,
    year_made SMALLINT DEFAULT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    press_label VARCHAR(160) DEFAULT NULL,
    press_url VARCHAR(500) DEFAULT NULL,
    orientation ENUM('landscape','portrait','square') NOT NULL DEFAULT 'landscape',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    on_homepage TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE askphotos_portfolio_frames (
    frame_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    KEY idx_frames_item (item_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE askphotos_settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB;

INSERT INTO askphotos_portfolio (title, client, year_made, description, orientation, sort_order, on_homepage) VALUES
('Salt Women of Ada', 'Personal project', 2025, 'Placeholder. The women who harvest salt on the Songor lagoon.', 'landscape', 1, 1),
('Kayayei', 'NGO commission', 2024, 'Placeholder. Head porters in Accra\'s markets.', 'portrait', 2, 0),
('Homowo', 'Editorial', 2024, 'Placeholder. The Ga harvest festival in Jamestown.', 'landscape', 3, 1),
('Faces of Osu', 'Personal project', 2023, 'Placeholder. A portrait series of neighbours.', 'square', 4, 0),
('Fishing at Dawn', 'Short documentary', 2023, 'Placeholder. A 6-minute film on Jamestown fishermen.', 'landscape', 5, 1),
('Volta Morning', 'Personal project', 2022, 'Placeholder.', 'landscape', 6, 0),
('Barber, Nima', 'Personal project', 2022, 'Placeholder.', 'portrait', 7, 0),
('Chale Wote 2023', 'Editorial', 2023, 'Placeholder.', 'landscape', 8, 0);

INSERT INTO askphotos_settings (setting_key, setting_value) VALUES
('hero_image', NULL),
('hero_label', 'Photography · Creative direction · Film'),
('hero_title', 'Dark skin and African stories,\ntold with Accra light.'),
('home_subtitle', 'Photography, creative direction, film.'),
('home_slides', '[]'),
('footer_blurb', 'Documentary lifestyle photography, creative direction and film from Accra.'),
('press_names', 'The Guardian\nCondé Nast Traveler\nPhoto Vogue\nIt''s Nice That\nBritish Journal of Photography'),
('social_instagram', 'https://www.instagram.com/askphotos_/'),
('social_tiktok', 'https://www.tiktok.com/@leelaisianeh'),
('social_pinterest', 'https://pin.it/23sdRYH0X'),
('social_youtube', 'https://www.youtube.com/@askphotos7902'),
('social_linkedin', '');

INSERT IGNORE INTO askphotos_settings (setting_key, setting_value) VALUES
('about_image', NULL),
('about_title', 'Hi, I''m Sianeh.'),
('about_body', 'I''m Sianeh A. Kpukuyou - Ask - a documentary lifestyle photographer, creative director and filmmaker based in Accra. My work celebrates dark skin and African stories in warm, sunlit frames.'),
('about_clients', 'WaterAid\nParamount\nTate Modern\nEl Anatsui\nBlack Women in Architecture'),
('home_subtitle', 'Photography, creative direction, film.'),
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
    orientation VARCHAR(12) NOT NULL DEFAULT 'auto',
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
    currency CHAR(3) NOT NULL DEFAULT 'GHS',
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

-- Print sizes. A0 and A1 only. Do not reinsert sizes an admin has deleted.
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
    ('acrylic', 'Acrylic', 3);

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

CREATE TABLE IF NOT EXISTS askphotos_now_films (
    film_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT,
    youtube_url VARCHAR(500) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO askphotos_settings (setting_key, setting_value) VALUES
('social_pinterest', 'https://pin.it/23sdRYH0X'),
('social_youtube', 'https://www.youtube.com/@askphotos7902'),
('social_extra', ''),
('owner_timezone', 'Africa/Accra'),
('now_body', '');
