-- RasaKitak Hub
-- Public Catalogue Demo Database
-- For local testing and demonstration only.

CREATE DATABASE IF NOT EXISTS rasakitak_demo
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE rasakitak_demo;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (category_id, name),
    FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories
(category_id, name)
VALUES
(1, 'Kek Lapis & Traditional Cakes'),
(2, 'Pepper'),
(3, 'Coffee & Beverages'),
(4, 'Dry Delicacies, Snacks & Sambal'),
(5, 'Gift & Festive Bundles');

INSERT IGNORE INTO products
(product_id, category_id, name, description,
 price, stock, image, is_available)
VALUES
(
    1, 1,
    'Sarawak Kek Lapis',
    'Traditional colourful Sarawak layered cake.',
    35.00, 20,
    'catalogue_images/kek_lapis.jpg', 1
),
(
    2, 2,
    'Sarawak Black Pepper',
    'Premium black pepper grown locally in Sarawak.',
    15.00, 30,
    'catalogue_images/black_pepper.jpg', 1
),
(
    3, 3,
    'Sarawak Coffee',
    'Locally roasted coffee with a rich aroma.',
    18.00, 25,
    'catalogue_images/sarawak_coffee.jpg', 1
),
(
    4, 4,
    'Sambal Ikan Bilis',
    'Traditional spicy sambal with crispy anchovies.',
    12.00, 40,
    'catalogue_images/sambal_ikan_bilis.jpg', 1
);
