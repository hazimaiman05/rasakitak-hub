-- Safe to run more than once. Select the rasakitak database first.
-- RasaKitak Hub: database name is rasakitak
CREATE TABLE IF NOT EXISTS users (
    user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    contact_no    VARCHAR(15)  NOT NULL,
    address       VARCHAR(200) NOT NULL,
    postcode      CHAR(5)      NOT NULL,
    city          VARCHAR(60)  NOT NULL,
    state         VARCHAR(40)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('member','seller','admin') NOT NULL DEFAULT 'member',
    seller_status ENUM('pending','approved','rejected') NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id  INT UNSIGNED NOT NULL,
    seller_id    INT UNSIGNED NULL,
    name         VARCHAR(100) NOT NULL,
    description  VARCHAR(1000) NOT NULL,
    price        DECIMAL(7,2) NOT NULL CHECK (price > 0 AND price <= 99999.99),
    stock        SMALLINT UNSIGNED NOT NULL DEFAULT 0 CHECK (stock <= 9999),
    image        VARCHAR(255) NULL,
    is_available BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE (category_id, name),
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    FOREIGN KEY (seller_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carts (
    cart_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    cart_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity   SMALLINT UNSIGNED NOT NULL CHECK (quantity >= 1),
    PRIMARY KEY (cart_id, product_id),
    FOREIGN KEY (cart_id) REFERENCES carts(cart_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    status           ENUM('Pending Payment','Confirmed','Processing',
                          'Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending Payment',
    total            DECIMAL(10,2) NOT NULL,
    delivery_address VARCHAR(350) NOT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_id   INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity   SMALLINT UNSIGNED NOT NULL CHECK (quantity >= 1),
    unit_price DECIMAL(7,2) NOT NULL,
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id   INT UNSIGNED NOT NULL,
    method     VARCHAR(30) NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    status     ENUM('Success','Failed') NOT NULL,
    paid_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
    log_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT UNSIGNED NOT NULL,
    action     VARCHAR(30) NOT NULL,
    record_id  INT UNSIGNED NOT NULL,
    old_value  VARCHAR(100),
    new_value  VARCHAR(100),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    changed_by INT UNSIGNED NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(100) NOT NULL,
    action VARCHAR(40) NOT NULL,
    old_price DECIMAL(7,2) NULL,
    new_price DECIMAL(7,2) NULL,
    old_stock SMALLINT UNSIGNED NULL,
    new_stock SMALLINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_product (product_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (category_id, name) VALUES
(1,'Kek Lapis & Traditional Cakes'),
(2,'Sarawak Black & White Pepper'),
(3,'Sarawak Coffee & Beverages'),
(4,'Dry Delicacies, Snacks & Sambal'),
(5,'Gift & Festive Bundles');

INSERT IGNORE INTO products (category_id, name, description, price, stock) VALUES
(1,'Kek Lapis Cheese','Sarawak layered cake with a rich cheese flavour.',35.00,20),
(1,'Kek Lapis Hati Parit','Patterned Sarawak layered cake for festive serving.',38.00,15),
(1,'Kek Lapis Evergreen','Green layered cake with a light pandan taste.',32.00,18),
(1,'Kuih Sepit','Thin, crispy folded biscuits made in small batches.',15.00,30),
(2,'Black Peppercorns','Whole Sarawak black peppercorns, 100 g pack.',18.00,50),
(2,'White Peppercorns','Whole Sarawak white peppercorns, 100 g pack.',22.00,40),
(2,'Ground Black Pepper','Finely ground Sarawak black pepper, 100 g bottle.',14.00,60),
(2,'Black Pepper Sauce','Ready-to-use black pepper sauce for cooking.',12.00,35),
(3,'Roasted Coffee Beans','Locally roasted Sarawak coffee beans, 250 g.',28.00,25),
(3,'Ground Coffee','Ground Sarawak coffee for home brewing, 250 g.',24.00,30),
(3,'Three Layer Tea Mix','Drink mix for making sweet layered tea at home.',16.00,40),
(3,'Coffee 3-in-1 Sachets','Instant coffee sachets with creamer and sugar.',20.00,45),
(4,'Belacan Bintulu','Shrimp paste block for sambal and everyday cooking.',15.00,40),
(4,'Sambal Ikan Bilis','Spicy anchovy sambal in a sealed jar.',13.00,35),
(4,'Keropok Ikan','Dried fish crackers, ready to fry at home.',10.00,50),
(4,'Salted Ikan Terubuk','Salted terubuk fish, vacuum packed for delivery.',30.00,12),
(5,'Taste of Sarawak Box','Assorted box of Sarawak snacks, pepper and coffee.',75.00,10),
(5,'Pepper Gift Set','Gift set of black and white Sarawak pepper.',45.00,15),
(5,'Coffee Lover Pack','Bundle of roasted beans and ground coffee.',55.00,12),
(5,'Festive Kek Lapis Hamper','Hamper with assorted kek lapis for celebrations.',90.00,8);

UPDATE products SET image = CONCAT('public/uploads/products/', image)
    WHERE image IS NOT NULL AND image <> '' AND image NOT LIKE '%/%';
