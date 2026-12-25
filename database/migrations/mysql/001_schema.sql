-- Caisse LM : schéma de la base de données (MySQL 8 / MariaDB 10.6+)
-- Auteur : LM-Code (https://lm-code.be)
--
-- Conventions :
--   - les montants sont stockés en CENTIMES (entiers) : aucune erreur d'arrondi ;
--   - les dates sont au format texte 'AAAA-MM-JJ HH:MM:SS' (identique en SQLite).

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    display_name  VARCHAR(80)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('manager', 'cashier') NOT NULL,
    active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    VARCHAR(19)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE categories (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(60)  NOT NULL,
    color      VARCHAR(16)  NOT NULL,
    icon       VARCHAR(40)  NOT NULL,
    position   INT          NOT NULL DEFAULT 0,
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at VARCHAR(19)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name        VARCHAR(120) NOT NULL,
    barcode     VARCHAR(32)  NULL UNIQUE,
    price_cents INT          NOT NULL,
    vat_rate    TINYINT      NOT NULL,
    stock       INT          NULL,
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  VARCHAR(19)  NOT NULL,
    updated_at  VARCHAR(19)  NOT NULL,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT chk_price CHECK (price_cents >= 0),
    CONSTRAINT chk_vat   CHECK (vat_rate IN (0, 6, 12, 21)),
    CONSTRAINT chk_stock CHECK (stock IS NULL OR stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE customers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    address    VARCHAR(300) NULL,
    phone      VARCHAR(30)  NULL,
    vat_number VARCHAR(20)  NULL,
    email      VARCHAR(190) NULL,
    notes      VARCHAR(500) NULL,
    created_at VARCHAR(19)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE sales (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number                VARCHAR(20)  NOT NULL UNIQUE,
    created_at            VARCHAR(19)  NOT NULL,
    cashier_id            INT UNSIGNED NOT NULL,
    customer_id           INT UNSIGNED NULL,
    payment_method        ENUM('cash', 'card', 'mobile') NOT NULL,
    amount_tendered_cents INT          NOT NULL,
    discount_percent      TINYINT      NOT NULL DEFAULT 0,
    discount_cents        INT          NOT NULL DEFAULT 0,
    total_cents           INT          NOT NULL,
    status                ENUM('completed', 'voided') NOT NULL DEFAULT 'completed',
    voided_at             VARCHAR(19)  NULL,
    voided_by             INT UNSIGNED NULL,
    void_reason           VARCHAR(255) NULL,
    INDEX idx_sales_created_at (created_at),
    INDEX idx_sales_customer (customer_id),
    CONSTRAINT fk_sales_cashier FOREIGN KEY (cashier_id) REFERENCES users (id),
    CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
    CONSTRAINT fk_sales_voided_by FOREIGN KEY (voided_by) REFERENCES users (id),
    CONSTRAINT chk_total CHECK (total_cents >= 0),
    CONSTRAINT chk_discount CHECK (discount_percent BETWEEN 0 AND 100 AND discount_cents >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE sale_lines (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id          INT UNSIGNED NOT NULL,
    product_id       INT UNSIGNED NOT NULL,
    product_name     VARCHAR(120) NOT NULL,
    unit_price_cents INT          NOT NULL,
    vat_rate         TINYINT      NOT NULL,
    quantity         INT          NOT NULL,
    discount_cents   INT          NOT NULL DEFAULT 0,
    total_cents      INT          NOT NULL,
    CONSTRAINT fk_lines_sale FOREIGN KEY (sale_id) REFERENCES sales (id),
    CONSTRAINT fk_lines_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT chk_qty CHECK (quantity > 0),
    CONSTRAINT chk_line_discount CHECK (discount_cents >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE invoices (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number           VARCHAR(20)  NOT NULL UNIQUE,
    year             SMALLINT     NOT NULL,
    sequence         INT          NOT NULL,
    sale_id          INT UNSIGNED NOT NULL UNIQUE,
    customer_id      INT UNSIGNED NOT NULL,
    customer_name    VARCHAR(150) NOT NULL,
    customer_address VARCHAR(300) NOT NULL,
    customer_vat     VARCHAR(20)  NULL,
    issued_at        VARCHAR(19)  NOT NULL,
    issued_by        INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_invoice_seq (year, sequence),
    CONSTRAINT fk_invoices_sale FOREIGN KEY (sale_id) REFERENCES sales (id),
    CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
    CONSTRAINT fk_invoices_user FOREIGN KEY (issued_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
-- Compteurs des numéros continus (tickets et factures), un par année.
CREATE TABLE counters (
    name  VARCHAR(16) NOT NULL,
    year  SMALLINT    NOT NULL,
    value INT         NOT NULL,
    PRIMARY KEY (name, year)
) ENGINE=InnoDB;
-- @@
CREATE TABLE audit_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    created_at VARCHAR(19)  NOT NULL,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(40)  NOT NULL,
    details    TEXT         NOT NULL,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- @@
CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(64) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at VARCHAR(19) NOT NULL,
    INDEX idx_login_attempts (username, ip, attempted_at)
) ENGINE=InnoDB;
-- @@
CREATE TABLE settings (
    name  VARCHAR(40)  PRIMARY KEY,
    value VARCHAR(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
