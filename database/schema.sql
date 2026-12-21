<<<<<<< HEAD
-- RasaKitak Hub: database name is rasakitak
=======
>>>>>>> main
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