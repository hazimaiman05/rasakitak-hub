-- RasaKitak Hub / Bob's module migration
-- Run this AFTER importing database/schema.sql. Safe to run more than once.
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

-- The existing schema already links products.category_id to categories.category_id.
-- InnoDB's default RESTRICT behaviour prevents deleting a category that still has products.
-- Products.seller_id references users.user_id and is used to enforce seller ownership.
