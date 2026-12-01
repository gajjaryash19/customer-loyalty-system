
-- Customer Loyalty Rewards System
-- Compatible with MySQL / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS customer_loyalty_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE customer_loyalty_system;


-- 1. USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 2. PRODUCTS
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    points_per_box INT NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 3. CODE BATCHES
CREATE TABLE code_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    points_per_code INT NOT NULL,
    quantity_generated INT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_batches_product
        FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_batches_admin
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- 4. PRODUCT CODES
-- Original codes are stored in private CSV files.
-- Only SHA-256 hashes are stored in this table.

CREATE TABLE product_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    code_hash CHAR(64) NOT NULL UNIQUE,
    status ENUM('unused', 'redeemed', 'disabled')
        NOT NULL DEFAULT 'unused',
    redeemed_by INT NULL,
    redeemed_at DATETIME NULL,

    CONSTRAINT fk_codes_batch
        FOREIGN KEY (batch_id) REFERENCES code_batches(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_codes_user
        FOREIGN KEY (redeemed_by) REFERENCES users(id)
        ON DELETE RESTRICT,

    INDEX idx_codes_batch (batch_id),
    INDEX idx_codes_status (status)
) ENGINE=InnoDB;


-- 5. REWARDS
CREATE TABLE rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    points_required INT NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 6. REWARD REDEMPTIONS
CREATE TABLE reward_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward_id INT NOT NULL,
    points_spent INT NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    coupon_code VARCHAR(50) NOT NULL UNIQUE,
    status ENUM('issued', 'redeemed') NOT NULL DEFAULT 'issued',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    redeemed_at DATETIME NULL,

    CONSTRAINT fk_redemptions_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_redemptions_reward
        FOREIGN KEY (reward_id) REFERENCES rewards(id)
        ON DELETE RESTRICT,

    INDEX idx_redemptions_user (user_id)
) ENGINE=InnoDB;


-- 7. POINT TRANSACTIONS
-- Positive points = earned.
-- Negative points = spent.
-- Balance is calculated using SUM(points_change).
-- Each transaction must reference one source:
-- product_code_id OR reward_redemption_id.

CREATE TABLE point_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_code_id INT NULL UNIQUE,
    reward_redemption_id INT NULL UNIQUE,
    points_change INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_transactions_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_transactions_product_code
        FOREIGN KEY (product_code_id) REFERENCES product_codes(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_transactions_redemption
        FOREIGN KEY (reward_redemption_id)
        REFERENCES reward_redemptions(id)
        ON DELETE RESTRICT,

    INDEX idx_transactions_user (user_id),
    INDEX idx_transactions_created (created_at)
) ENGINE=InnoDB;