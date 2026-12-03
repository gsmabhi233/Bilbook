-- Billing Hub - MySQL / MariaDB Schema
-- Optional: Import this file into MySQL/phpMyAdmin if DB_DRIVER is set to 'mysql' in config.php.
-- Note: api/db.php also auto-creates all tables on first run for both SQLite and MySQL.

CREATE DATABASE IF NOT EXISTS `billing_hub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `billing_hub`;

CREATE TABLE IF NOT EXISTS `shops` (
    `sync_key` VARCHAR(80) NOT NULL PRIMARY KEY,
    `admin_password_hash` VARCHAR(255) NOT NULL,
    `settings_json` LONGTEXT NOT NULL,
    `categories_json` LONGTEXT NOT NULL,
    `deleted_items_json` LONGTEXT NOT NULL,
    `revision` INT NOT NULL DEFAULT 1,
    `updated_at` VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_items` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `name` VARCHAR(255) NOT NULL DEFAULT '',
    `barcode` VARCHAR(120) NOT NULL DEFAULT '',
    `category` VARCHAR(120) NOT NULL DEFAULT 'General',
    `supplier` VARCHAR(180) NOT NULL DEFAULT 'None',
    `brand` VARCHAR(120) NOT NULL DEFAULT '',
    `unit` VARCHAR(40) NOT NULL DEFAULT 'pcs',
    `warranty` VARCHAR(120) NOT NULL DEFAULT '',
    `purchase_price` DOUBLE NOT NULL DEFAULT 0,
    `price` DOUBLE NOT NULL DEFAULT 0,
    `reseller_price` DOUBLE NOT NULL DEFAULT 0,
    `stock` DOUBLE NOT NULL DEFAULT 0,
    `image` LONGTEXT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customers` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `name` VARCHAR(255) NOT NULL DEFAULT '',
    `phone` VARCHAR(60) NOT NULL DEFAULT '--',
    `dob` VARCHAR(40) NOT NULL DEFAULT '',
    `anniversary` VARCHAR(40) NOT NULL DEFAULT '',
    `type` VARCHAR(40) NOT NULL DEFAULT 'Customer',
    `spent` DOUBLE NOT NULL DEFAULT 0,
    `due` DOUBLE NOT NULL DEFAULT 0,
    `points` DOUBLE NOT NULL DEFAULT 0,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `name` VARCHAR(255) NOT NULL DEFAULT '',
    `company` VARCHAR(255) NOT NULL DEFAULT '',
    `phone` VARCHAR(60) NOT NULL DEFAULT '',
    `wa` VARCHAR(60) NOT NULL DEFAULT '',
    `email` VARCHAR(180) NOT NULL DEFAULT '',
    `tax` VARCHAR(80) NOT NULL DEFAULT '',
    `address` TEXT NULL,
    `state` VARCHAR(120) NOT NULL DEFAULT '',
    `total_bought` DOUBLE NOT NULL DEFAULT 0,
    `total_paid` DOUBLE NOT NULL DEFAULT 0,
    `opening_balance` DOUBLE NOT NULL DEFAULT 0,
    `due` DOUBLE NOT NULL DEFAULT 0,
    `terms` VARCHAR(60) NOT NULL DEFAULT 'Cash',
    `notes` TEXT NULL,
    `history_json` LONGTEXT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sales` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `timestamp_ms` BIGINT NOT NULL DEFAULT 0,
    `date_str` VARCHAR(100) NOT NULL DEFAULT '',
    `cust` VARCHAR(255) NOT NULL DEFAULT 'Walk-in',
    `cust_id` VARCHAR(80) NULL,
    `phone` VARCHAR(60) NOT NULL DEFAULT '--',
    `total` DOUBLE NOT NULL DEFAULT 0,
    `tax` DOUBLE NOT NULL DEFAULT 0,
    `due` DOUBLE NOT NULL DEFAULT 0,
    `advance_paid` DOUBLE NULL,
    `pay_mode` VARCHAR(40) NOT NULL DEFAULT 'Cash',
    `split_cash` DOUBLE NOT NULL DEFAULT 0,
    `split_upi` DOUBLE NOT NULL DEFAULT 0,
    `cashier` VARCHAR(120) NOT NULL DEFAULT 'Admin',
    `returned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_job_card` TINYINT(1) NOT NULL DEFAULT 0,
    `is_reseller_order` TINYINT(1) NOT NULL DEFAULT 0,
    `order_status` VARCHAR(60) NOT NULL DEFAULT 'Pending',
    `items_json` LONGTEXT NOT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `cat` VARCHAR(120) NOT NULL DEFAULT 'Other',
    `date_str` VARCHAR(80) NOT NULL DEFAULT '',
    `description` TEXT NULL,
    `amt` DOUBLE NOT NULL DEFAULT 0,
    `receipt` LONGTEXT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quotations` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `date_str` VARCHAR(80) NOT NULL DEFAULT '',
    `cust` VARCHAR(255) NOT NULL DEFAULT 'Walk-in',
    `phone` VARCHAR(60) NOT NULL DEFAULT '--',
    `tax` DOUBLE NOT NULL DEFAULT 0,
    `total` DOUBLE NOT NULL DEFAULT 0,
    `items_json` LONGTEXT NOT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `credit_notes` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `date_str` VARCHAR(100) NOT NULL DEFAULT '',
    `sale_id` VARCHAR(80) NOT NULL DEFAULT '',
    `cust` VARCHAR(255) NOT NULL DEFAULT '',
    `cust_id` VARCHAR(80) NULL,
    `phone` VARCHAR(60) NOT NULL DEFAULT '--',
    `total_refund` DOUBLE NOT NULL DEFAULT 0,
    `reason` VARCHAR(255) NOT NULL DEFAULT '',
    `settlement_mode` VARCHAR(120) NOT NULL DEFAULT '',
    `cashier` VARCHAR(120) NOT NULL DEFAULT 'Admin',
    `items_json` LONGTEXT NOT NULL,
    `extra_json` LONGTEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `held_bills` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `payload_json` LONGTEXT NOT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupons` (
    `shop_key` VARCHAR(80) NOT NULL,
    `code` VARCHAR(80) NOT NULL,
    `type` VARCHAR(20) NOT NULL DEFAULT 'flat',
    `val` DOUBLE NOT NULL DEFAULT 0,
    `min_order` DOUBLE NOT NULL DEFAULT 0,
    `max_disc` DOUBLE NOT NULL DEFAULT 0,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `times_used` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`shop_key`, `code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `shop_key` VARCHAR(80) NOT NULL,
    `id` VARCHAR(80) NOT NULL,
    `timestamp_str` VARCHAR(60) NOT NULL DEFAULT '',
    `date_str` VARCHAR(60) NOT NULL DEFAULT '',
    `time_str` VARCHAR(60) NOT NULL DEFAULT '',
    `staff` VARCHAR(120) NOT NULL DEFAULT 'Admin',
    `action` VARCHAR(120) NOT NULL DEFAULT '',
    `details` TEXT NULL,
    PRIMARY KEY (`shop_key`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
