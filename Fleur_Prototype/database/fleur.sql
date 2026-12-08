CREATE DATABASE IF NOT EXISTS fleur_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fleur_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS stock_movements;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS schedule_slots;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(140) NOT NULL,
    category ENUM('flower','bouquet','wrapping','ribbon','decoration') NOT NULL,
    description VARCHAR(500) NULL,
    color_label VARCHAR(80) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    unit_label VARCHAR(30) NOT NULL DEFAULT 'piece',
    icon VARCHAR(12) NOT NULL DEFAULT '🌷',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_category_active (category, is_active)
) ENGINE=InnoDB;

CREATE TABLE schedule_slots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schedule_date DATE NOT NULL,
    time_window VARCHAR(40) NOT NULL,
    fulfillment_method ENUM('pickup','delivery') NOT NULL,
    capacity INT NOT NULL DEFAULT 6,
    reserved_count INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_schedule_slot (schedule_date, time_window, fulfillment_method)
) ENGINE=InnoDB;

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(32) NOT NULL UNIQUE,
    idempotency_key VARCHAR(80) NULL UNIQUE,
    source ENUM('website','kiosk') NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NULL,
    fulfillment_method ENUM('pickup','delivery') NOT NULL,
    schedule_slot_id INT UNSIGNED NULL,
    delivery_address VARCHAR(500) NULL,
    scheduled_date DATE NOT NULL,
    scheduled_time VARCHAR(40) NOT NULL,
    notes VARCHAR(500) NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Pending',
    stock_released TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_status_created (status, created_at),
    CONSTRAINT fk_orders_schedule_slot FOREIGN KEY (schedule_slot_id) REFERENCES schedule_slots(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(140) NOT NULL,
    category VARCHAR(30) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NULL,
    movement_type ENUM('initial','reserved','released','adjustment') NOT NULL,
    quantity_change INT NOT NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_stock_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    INDEX idx_stock_product_created (product_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(40) NULL,
    to_status VARCHAR(40) NOT NULL,
    changed_by INT UNSIGNED NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_history_order_created (order_id, created_at)
) ENGINE=InnoDB;

INSERT INTO users (full_name, email, password_hash, role) VALUES
('Fleur Shop Administrator', 'admin@fleur.local', '$2y$12$oLc0S6R1uJgr9W///2a92OH5FLDhLm9KB8jf9WDK5FUE8K23qVNkW', 'admin');

INSERT INTO products (sku, name, category, description, color_label, price, stock, unit_label, icon) VALUES
('FL-ROS-RED', 'Red Roses', 'flower', 'Classic red roses for romantic and celebratory arrangements.', 'Red', 65.00, 80, 'stem', '🌹'),
('FL-ROS-WHT', 'White Roses', 'flower', 'Elegant white roses for clean and timeless bouquets.', 'White', 65.00, 50, 'stem', '🥀'),
('FL-CAR-PNK', 'Pink Carnations', 'flower', 'Soft pink carnations for a gentle, full arrangement.', 'Pink', 35.00, 100, 'stem', '🌸'),
('FL-BAB-WHT', 'Baby’s Breath', 'flower', 'Small white filler flowers for added texture.', 'White', 30.00, 65, 'bunch', '🌼'),
('FL-SUN-YEL', 'Sunflowers', 'flower', 'Bright sunflowers that create a cheerful focal point.', 'Yellow', 85.00, 35, 'stem', '🌻'),
('FL-TUL-WHT', 'White Tulips', 'flower', 'Simple, graceful tulips for modern arrangements.', 'White', 95.00, 25, 'stem', '🌷'),
('FL-EUC-GRN', 'Eucalyptus', 'flower', 'Green foliage for shape and natural texture.', 'Green', 25.00, 60, 'stem', '🌿'),
('BQ-ROS-CLS', 'Classic Rose Bouquet', 'bouquet', 'A ready-made bouquet of red roses with premium wrapping.', 'Red', 850.00, 8, 'bouquet', '💐'),
('BQ-SUN-MIX', 'Sunshine Mix', 'bouquet', 'A bright mixed bouquet with sunny yellow accents.', 'Yellow', 720.00, 6, 'bouquet', '🌻'),
('BQ-PAS-DRE', 'Pastel Dreams', 'bouquet', 'A soft pastel arrangement for thoughtful occasions.', 'Pastel', 980.00, 5, 'bouquet', '🌷'),
('WR-KRAFT', 'Kraft Paper Wrap', 'wrapping', 'Natural kraft wrapping paper.', 'Brown', 45.00, 100, 'sheet', '📜'),
('WR-PINK', 'Matte Pink Wrap', 'wrapping', 'Soft matte pink wrapping paper.', 'Pink', 55.00, 80, 'sheet', '🎀'),
('WR-CLEAR', 'Clear Wrap', 'wrapping', 'Transparent protective wrap.', 'Clear', 25.00, 100, 'sheet', '✨'),
('RB-SATIN', 'Satin Ribbon', 'ribbon', 'Classic satin ribbon for finishing a bouquet.', 'Assorted', 20.00, 120, 'length', '🎗️'),
('RB-ORG', 'Organza Ribbon', 'ribbon', 'Lightweight organza ribbon.', 'Assorted', 30.00, 80, 'length', '🎀'),
('DC-CARD', 'Mini Message Card', 'decoration', 'Small card for a personal message.', 'Cream', 15.00, 150, 'piece', '💌'),
('DC-PEARL', 'Pearl Pins', 'decoration', 'Decorative pearl pins for bouquet accents.', 'White', 35.00, 70, 'set', '🤍');

INSERT INTO stock_movements (product_id, movement_type, quantity_change, note)
SELECT id, 'initial', stock, 'Initial demo inventory' FROM products;
