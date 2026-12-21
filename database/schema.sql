-- RasaKitak Hub: database name is rasakitak
CREATE TABLE users (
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

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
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
