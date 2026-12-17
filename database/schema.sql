-- =====================================================================
-- POS EDU — Cấu trúc cơ sở dữ liệu (MySQL 8 / MariaDB 10.6+)
-- Tham chiếu Bảng 5 trong đề cương: Users, DiningTables/Rooms, MenuItems,
-- Ingredients, Customers, Sales, SaleItems + bảng mở rộng phục vụ đào tạo.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(40) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(120) NOT NULL,
    email           VARCHAR(120) NULL,
    role            ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
    pos_terminal_no INT NOT NULL DEFAULT 1,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at   DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS areas (
    area_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name_vi     VARCHAR(80) NOT NULL,
    name_en     VARCHAR(80) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dining_tables (
    table_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_id     INT UNSIGNED NOT NULL,
    table_code  VARCHAR(20) NOT NULL UNIQUE,
    capacity    INT NOT NULL DEFAULT 4,
    status      ENUM('free','occupied','reserved','merged') NOT NULL DEFAULT 'free',
    merged_into INT UNSIGNED NULL,
    note        VARCHAR(255) NULL,
    CONSTRAINT fk_table_area FOREIGN KEY (area_id) REFERENCES areas(area_id),
    CONSTRAINT fk_table_merged FOREIGN KEY (merged_into) REFERENCES dining_tables(table_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(30) NOT NULL UNIQUE,
    name_vi     VARCHAR(80) NOT NULL,
    name_en     VARCHAR(80) NOT NULL,
    icon        VARCHAR(30) NOT NULL DEFAULT 'receipt',
    sort_order  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items (
    item_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id   INT UNSIGNED NOT NULL,
    code          VARCHAR(20) NOT NULL UNIQUE,
    name_vi       VARCHAR(120) NOT NULL,
    name_en       VARCHAR(120) NOT NULL,
    price         DECIMAL(12,0) NOT NULL DEFAULT 0,
    cost_price    DECIMAL(12,0) NOT NULL DEFAULT 0,
    unit          VARCHAR(20) NOT NULL DEFAULT 'phần',
    is_available  TINYINT(1) NOT NULL DEFAULT 1,
    is_signature  TINYINT(1) NOT NULL DEFAULT 0,
    vat_rate      DECIMAL(5,2) NOT NULL DEFAULT 8.00,
    sort_order    INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_item_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ingredients (
    ingredient_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    unit          VARCHAR(20) NOT NULL,
    stock_qty     DECIMAL(12,2) NOT NULL DEFAULT 0,
    min_qty       DECIMAL(12,2) NOT NULL DEFAULT 0,
    unit_cost     DECIMAL(12,0) NOT NULL DEFAULT 0,
    expiry_date   DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipe (
    item_id       INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    qty           DECIMAL(10,3) NOT NULL DEFAULT 0,
    PRIMARY KEY (item_id, ingredient_id),
    CONSTRAINT fk_recipe_item FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE CASCADE,
    CONSTRAINT fk_recipe_ing FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modifiers (
    modifier_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name_vi     VARCHAR(80) NOT NULL,
    name_en     VARCHAR(80) NOT NULL,
    price_delta DECIMAL(10,0) NOT NULL DEFAULT 0,
    sort_order  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    customer_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120) NOT NULL,
    phone        VARCHAR(20) NULL,
    email        VARCHAR(120) NULL,
    loyalty_tier ENUM('bronze','silver','gold','vip') NOT NULL DEFAULT 'bronze',
    loyalty_points INT NOT NULL DEFAULT 0,
    room_no      VARCHAR(20) NULL,
    note         VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shifts (
    shift_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    terminal_no INT NOT NULL DEFAULT 1,
    opened_at   DATETIME NOT NULL,
    closed_at   DATETIME NULL,
    opening_cash DECIMAL(12,0) NOT NULL DEFAULT 0,
    closing_cash DECIMAL(12,0) NULL,
    counted_cash DECIMAL(12,0) NULL,
    difference  DECIMAL(12,0) NULL,
    status      ENUM('open','closed') NOT NULL DEFAULT 'open',
    note        VARCHAR(255) NULL,
    CONSTRAINT fk_shift_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
    sale_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bill_no       VARCHAR(30) NULL UNIQUE,
    transaction_no INT UNSIGNED NULL,
    sale_type     ENUM('pos','hold','delivery') NOT NULL DEFAULT 'pos',
    table_id      INT UNSIGNED NULL,
    customer_id   INT UNSIGNED NULL,
    user_id       INT UNSIGNED NOT NULL,
    shift_id      INT UNSIGNED NULL,
    terminal_no   INT NOT NULL DEFAULT 1,
    guests        INT NOT NULL DEFAULT 1,
    subtotal      DECIMAL(12,0) NOT NULL DEFAULT 0,
    discount_pct  DECIMAL(5,2) NOT NULL DEFAULT 0,
    discount_amt  DECIMAL(12,0) NOT NULL DEFAULT 0,
    vat_amt       DECIMAL(12,0) NOT NULL DEFAULT 0,
    service_amt   DECIMAL(12,0) NOT NULL DEFAULT 0,
    total_amount  DECIMAL(12,0) NOT NULL DEFAULT 0,
    deposit_amt   DECIMAL(12,0) NOT NULL DEFAULT 0,
    payment_type  ENUM('cash','card_domestic','card_intl','transfer','room') NULL,
    status        ENUM('open','paid','void','returned') NOT NULL DEFAULT 'open',
    delivery_at   DATETIME NULL,
    delivery_to   VARCHAR(255) NULL,
    note          VARCHAR(255) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at       DATETIME NULL,
    void_at       DATETIME NULL,
    void_by       INT UNSIGNED NULL,
    void_reason   VARCHAR(255) NULL,
    parent_sale_id INT UNSIGNED NULL,
    CONSTRAINT fk_sale_table FOREIGN KEY (table_id) REFERENCES dining_tables(table_id),
    CONSTRAINT fk_sale_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_sale_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_sale_shift FOREIGN KEY (shift_id) REFERENCES shifts(shift_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_items (
    sale_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id      INT UNSIGNED NOT NULL,
    item_id      INT UNSIGNED NOT NULL,
    quantity     DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price   DECIMAL(12,0) NOT NULL,
    modifier_note VARCHAR(255) NULL,
    is_returned  TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_si_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
    CONSTRAINT fk_si_item FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_sale_status ON sales(status, created_at);
CREATE INDEX idx_sale_user ON sales(user_id, created_at);
CREATE INDEX idx_sale_type ON sales(sale_type, status);
CREATE INDEX idx_si_sale ON sale_items(sale_id);