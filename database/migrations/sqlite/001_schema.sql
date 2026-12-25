-- Caisse LM : schéma de la base de données (SQLite)
-- Auteur : LM-Code (https://lm-code.be)
--
-- Conventions :
--   - les montants sont stockés en CENTIMES (entiers) : aucune erreur d'arrondi ;
--   - les dates sont au format texte 'AAAA-MM-JJ HH:MM:SS' (identique en MySQL).

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    display_name  VARCHAR(80)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(16)  NOT NULL CHECK (role IN ('manager', 'cashier')),
    active        INTEGER      NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at    VARCHAR(19)  NOT NULL
);
-- @@
CREATE TABLE categories (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       VARCHAR(60) NOT NULL,
    color      VARCHAR(16) NOT NULL,
    icon       VARCHAR(40) NOT NULL,
    position   INTEGER     NOT NULL DEFAULT 0,
    active     INTEGER     NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at VARCHAR(19) NOT NULL
);
-- @@
CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER      NULL REFERENCES categories (id),
    name        VARCHAR(120) NOT NULL,
    barcode     VARCHAR(32)  NULL UNIQUE,
    price_cents INTEGER      NOT NULL CHECK (price_cents >= 0),
    vat_rate    INTEGER      NOT NULL CHECK (vat_rate IN (0, 6, 12, 21)),
    stock       INTEGER      NULL CHECK (stock IS NULL OR stock >= 0),
    active      INTEGER      NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at  VARCHAR(19)  NOT NULL,
    updated_at  VARCHAR(19)  NOT NULL
);
-- @@
CREATE TABLE customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       VARCHAR(150) NOT NULL,
    address    VARCHAR(300) NULL,
    phone      VARCHAR(30)  NULL,
    vat_number VARCHAR(20)  NULL,
    email      VARCHAR(190) NULL,
    notes      VARCHAR(500) NULL,
    created_at VARCHAR(19)  NOT NULL
);
-- @@
CREATE TABLE sales (
    id                    INTEGER PRIMARY KEY AUTOINCREMENT,
    number                VARCHAR(20) NOT NULL UNIQUE,
    created_at            VARCHAR(19) NOT NULL,
    cashier_id            INTEGER     NOT NULL REFERENCES users (id),
    customer_id           INTEGER     NULL REFERENCES customers (id),
    payment_method        VARCHAR(8)  NOT NULL CHECK (payment_method IN ('cash', 'card', 'mobile')),
    amount_tendered_cents INTEGER     NOT NULL,
    discount_percent      INTEGER     NOT NULL DEFAULT 0 CHECK (discount_percent BETWEEN 0 AND 100),
    discount_cents        INTEGER     NOT NULL DEFAULT 0 CHECK (discount_cents >= 0),
    total_cents           INTEGER     NOT NULL CHECK (total_cents >= 0),
    status                VARCHAR(10) NOT NULL DEFAULT 'completed' CHECK (status IN ('completed', 'voided')),
    voided_at             VARCHAR(19) NULL,
    voided_by             INTEGER     NULL REFERENCES users (id),
    void_reason           VARCHAR(255) NULL
);
-- @@
CREATE INDEX idx_sales_created_at ON sales (created_at);
-- @@
CREATE INDEX idx_sales_customer ON sales (customer_id);
-- @@
CREATE TABLE sale_lines (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_id          INTEGER      NOT NULL REFERENCES sales (id),
    product_id       INTEGER      NOT NULL REFERENCES products (id),
    product_name     VARCHAR(120) NOT NULL,
    unit_price_cents INTEGER      NOT NULL CHECK (unit_price_cents >= 0),
    vat_rate         INTEGER      NOT NULL,
    quantity         INTEGER      NOT NULL CHECK (quantity > 0),
    discount_cents   INTEGER      NOT NULL DEFAULT 0 CHECK (discount_cents >= 0),
    total_cents      INTEGER      NOT NULL
);
-- @@
CREATE TABLE invoices (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    number           VARCHAR(20)  NOT NULL UNIQUE,
    year             INTEGER      NOT NULL,
    sequence         INTEGER      NOT NULL,
    sale_id          INTEGER      NOT NULL UNIQUE REFERENCES sales (id),
    customer_id      INTEGER      NOT NULL REFERENCES customers (id),
    customer_name    VARCHAR(150) NOT NULL,
    customer_address VARCHAR(300) NOT NULL,
    customer_vat     VARCHAR(20)  NULL,
    issued_at        VARCHAR(19)  NOT NULL,
    issued_by        INTEGER      NOT NULL REFERENCES users (id),
    UNIQUE (year, sequence)
);
-- @@
-- Compteurs des numéros continus (tickets et factures), un par année.
CREATE TABLE counters (
    name  VARCHAR(16) NOT NULL,
    year  INTEGER     NOT NULL,
    value INTEGER     NOT NULL,
    PRIMARY KEY (name, year)
);
-- @@
CREATE TABLE audit_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at VARCHAR(19) NOT NULL,
    user_id    INTEGER     NULL REFERENCES users (id),
    action     VARCHAR(40) NOT NULL,
    details    TEXT        NOT NULL
);
-- @@
CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    username     VARCHAR(64) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at VARCHAR(19) NOT NULL
);
-- @@
CREATE INDEX idx_login_attempts ON login_attempts (username, ip, attempted_at);
-- @@
CREATE TABLE settings (
    name  VARCHAR(40)  PRIMARY KEY,
    value VARCHAR(500) NOT NULL
);
