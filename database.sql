-- ============================================================
-- ASD-Electric CRM System - Database Schema
-- Factory: Cable-Carrying Systems Production
-- Version: 1.0 | Engine: InnoDB | Charset: utf8mb4
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Create and select the database
CREATE DATABASE IF NOT EXISTS `asd_electric_crm`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `asd_electric_crm`;

-- ============================================================
-- TABLE: roles
-- Stores the three system roles for RBAC
-- ============================================================
CREATE TABLE `roles` (
    `id`        TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_name` VARCHAR(50)      NOT NULL COMMENT 'Admin | Manager | Warehouse',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='User roles for RBAC';

INSERT INTO `roles` (`id`, `role_name`) VALUES
    (1, 'Admin'),
    (2, 'Manager'),
    (3, 'Warehouse');

-- ============================================================
-- TABLE: users
-- System users (employees / interns)
-- ============================================================
CREATE TABLE `users` (
    `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `login`         VARCHAR(80)      NOT NULL COMMENT 'Unique login name',
    `password_hash` VARCHAR(255)     NOT NULL COMMENT 'bcrypt hash via password_hash()',
    `full_name`     VARCHAR(150)     NOT NULL COMMENT 'Full employee name',
    `role_id`       TINYINT UNSIGNED NOT NULL COMMENT 'FK to roles.id',
    `created_at`    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_login` (`login`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='System users';

-- Default password for all seed users: "password123"
INSERT INTO `users` (`login`, `password_hash`, `full_name`, `role_id`) VALUES
    ('admin',    '$2y$12$eImiTXuWVxfM37uY4JANjQ==invalid_replace_me', 'System Administrator', 1),
    ('manager1', '$2y$12$eImiTXuWVxfM37uY4JANjQ==invalid_replace_me', 'Ivan Petrov',          2),
    ('nsalokina','$2y$12$eImiTXuWVxfM37uY4JANjQ==invalid_replace_me', 'Natalia Salokina',     3);
-- NOTE: Run setup_passwords.php once after import to set real bcrypt hashes.

-- ============================================================
-- TABLE: clients
-- Customer companies that place orders
-- ============================================================
CREATE TABLE `clients` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_name` VARCHAR(200) NOT NULL COMMENT 'Legal company name',
    `inn`          VARCHAR(12)  NOT NULL COMMENT 'Tax ID (INN) — 10 or 12 digits',
    `phone`        VARCHAR(30)  NOT NULL,
    `email`        VARCHAR(120) NOT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_inn` (`inn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Customer companies';

INSERT INTO `clients` (`company_name`, `inn`, `phone`, `email`) VALUES
    ('ООО «СтройМонтаж»',  '7701234567',   '+7 495 123-45-67', 'info@stroymontazh.ru'),
    ('АО «ЭнергоСеть»',    '5001234567',   '+7 812 987-65-43', 'zakupki@energoset.ru'),
    ('ИП Сидоров А.В.',    '771234567890', '+7 903 555-12-34', 'sidorov@mail.ru');

-- ============================================================
-- TABLE: products
-- Cable-tray / carrying-system product catalogue + stock
-- ============================================================
CREATE TABLE `products` (
    `id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `article`   VARCHAR(50)   NOT NULL COMMENT 'Internal SKU / article number',
    `name`      VARCHAR(200)  NOT NULL COMMENT 'Product display name',
    `category`  VARCHAR(100)  NOT NULL COMMENT 'Product group / category',
    `quantity`  INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT 'Current warehouse stock (units)',
    `price`     DECIMAL(12,2) NOT NULL COMMENT 'Selling price per unit (RUB)',
    `thickness` DECIMAL(5,2)  NULL     COMMENT 'Sheet metal thickness (mm)',
    `width`     SMALLINT      NULL     COMMENT 'Tray width (mm)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_article` (`article`),
    KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Product catalogue with warehouse stock levels';

INSERT INTO `products` (`article`, `name`, `category`, `quantity`, `price`, `thickness`, `width`) VALUES
    ('LPF-50-50',  'Лоток перфорированный 50×50',           'Лоток перфорированный', 320, 185.00, 0.70,  50),
    ('LPF-100-50', 'Лоток перфорированный 100×50',          'Лоток перфорированный', 210, 245.00, 0.70, 100),
    ('LPF-200-65', 'Лоток перфорированный 200×65',          'Лоток перфорированный', 150, 390.00, 1.00, 200),
    ('LGL-100-50', 'Лоток глухой 100×50',                   'Лоток глухой',          180, 270.00, 0.70, 100),
    ('LGL-200-65', 'Лоток глухой 200×65',                   'Лоток глухой',           95, 420.00, 1.00, 200),
    ('KK-40-16',   'Кабель-канал 40×16 с крышкой',          'Кабель-канал',           500,  95.00, NULL,  40),
    ('KK-60-40',   'Кабель-канал 60×40 с крышкой',          'Кабель-канал',           340, 145.00, NULL,  60),
    ('SHM-200',    'Шина монтажная перфорированная 200мм',   'Шина монтажная',         120, 310.00, 2.00, 200),
    ('UGO-90',     'Угол горизонтальный 90° универсальный', 'Фитинги',                 88, 210.00, 0.70, NULL),
    ('KRP-100',    'Крышка лотка перфорированного 100мм',   'Крышки',                 275, 130.00, 0.55, 100);

-- ============================================================
-- TABLE: orders
-- Sales order headers
-- ============================================================
CREATE TABLE `orders` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `client_id`    INT UNSIGNED  NOT NULL COMMENT 'FK to clients.id',
    `user_id`      INT UNSIGNED  NOT NULL COMMENT 'FK to users.id (responsible manager)',
    `status`       ENUM('new','in_progress','shipped','completed','cancelled')
                                 NOT NULL DEFAULT 'new',
    `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Order total (RUB)',
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_orders_client` (`client_id`),
    KEY `idx_orders_user`   (`user_id`),
    KEY `idx_orders_status` (`status`),
    CONSTRAINT `fk_orders_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
    CONSTRAINT `fk_orders_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`   (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Sales order headers';

INSERT INTO `orders` (`client_id`, `user_id`, `status`, `total_amount`, `created_at`) VALUES
    (1, 2, 'completed',   47350.00, '2025-06-01 09:15:00'),
    (2, 2, 'in_progress', 22560.00, '2025-06-10 14:30:00'),
    (3, 2, 'new',          8750.00, '2025-06-15 11:00:00');

-- ============================================================
-- TABLE: order_items
-- Individual line-items belonging to an order
-- ============================================================
CREATE TABLE `order_items` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `order_id`   INT UNSIGNED  NOT NULL COMMENT 'FK to orders.id',
    `product_id` INT UNSIGNED  NOT NULL COMMENT 'FK to products.id',
    `quantity`   INT UNSIGNED  NOT NULL DEFAULT 1,
    `item_price` DECIMAL(12,2) NOT NULL COMMENT 'Unit price locked at order time',
    PRIMARY KEY (`id`),
    KEY `idx_items_order`   (`order_id`),
    KEY `idx_items_product` (`product_id`),
    CONSTRAINT `fk_items_order`   FOREIGN KEY (`order_id`)   REFERENCES `orders`   (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Order line items';

INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `item_price`) VALUES
    (1, 1, 100, 185.00),
    (1, 3,  50, 390.00),
    (1, 9,  40, 210.00),
    (2, 4,  60, 270.00),
    (2, 6, 120,  95.00),
    (3, 7,  30, 145.00),
    (3, 8,  10, 310.00);

SET FOREIGN_KEY_CHECKS = 1;
-- ============================================================
-- End of ASD-Electric CRM schema
-- ============================================================
