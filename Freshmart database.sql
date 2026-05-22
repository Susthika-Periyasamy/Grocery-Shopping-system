-- ════════════════════════════════════════════════════════════
--  FreshMart — Complete Database Setup
--  HOW TO USE:
--  1. Open phpMyAdmin → http://localhost/phpmyadmin
--  2. Click "Import" tab
--  3. Choose this file → Click "Go"
--  (OR paste into the SQL tab and click Go)
-- ════════════════════════════════════════════════════════════

-- ── STEP 1: Create & Select Database ─────────────────────────
CREATE DATABASE IF NOT EXISTS `freshmart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `freshmart`;

-- ── STEP 2: Drop old tables (safe re-run) ────────────────────
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `customers`;
SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════
--  TABLE: categories
-- ════════════════════════════════════════════════════════════
CREATE TABLE `categories` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `emoji`      VARCHAR(10)  DEFAULT '🏷️',
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  TABLE: customers
-- ════════════════════════════════════════════════════════════
CREATE TABLE `customers` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(150) NOT NULL UNIQUE,
  `phone`      VARCHAR(20)  DEFAULT '',
  `address`    TEXT         DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  TABLE: products
-- ════════════════════════════════════════════════════════════
CREATE TABLE `products` (
  `id`          INT           NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150)  NOT NULL,
  `category_id` INT           NOT NULL,
  `price`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock`       INT           NOT NULL DEFAULT 0,
  `emoji`       VARCHAR(10)   DEFAULT '📦',
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  TABLE: orders
-- ════════════════════════════════════════════════════════════
CREATE TABLE `orders` (
  `id`          INT           NOT NULL AUTO_INCREMENT,
  `customer_id` INT           NOT NULL,
  `subtotal`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  TABLE: order_items
-- ════════════════════════════════════════════════════════════
CREATE TABLE `order_items` (
  `id`          INT           NOT NULL AUTO_INCREMENT,
  `order_id`    INT           NOT NULL,
  `product_id`  INT           NOT NULL,
  `qty`         INT           NOT NULL DEFAULT 1,
  `unit_price`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  SAMPLE DATA: Categories
-- ════════════════════════════════════════════════════════════
INSERT INTO `categories` (`id`, `name`, `emoji`) VALUES
(1, 'Vegetables',  '🥬'),
(2, 'Fruits',      '🍎'),
(3, 'Dairy',       '🥛'),
(4, 'Bakery',      '🍞'),
(5, 'Meat & Fish', '🥩'),
(6, 'Beverages',   '🧃'),
(7, 'Household',   '🧹'),
(8, 'Snacks',      '🍿');

-- ════════════════════════════════════════════════════════════
--  SAMPLE DATA: Products
-- ════════════════════════════════════════════════════════════
INSERT INTO `products` (`name`, `category_id`, `price`, `stock`, `emoji`) VALUES
-- Vegetables
('Tomatoes',      1,  25.00, 150, '🍅'),
('Onions',        1,  30.00, 200, '🧅'),
('Spinach',       1,  20.00,  80, '🥬'),
('Potatoes',      1,  35.00, 180, '🥔'),
('Carrots',       1,  28.00, 120, '🥕'),
('Broccoli',      1,  45.00,  60, '🥦'),
-- Fruits
('Apples',        2,  80.00, 120, '🍎'),
('Bananas',       2,  50.00,  90, '🍌'),
('Mangoes',       2, 120.00,  60, '🥭'),
('Oranges',       2,  70.00, 100, '🍊'),
('Grapes',        2,  90.00,  50, '🍇'),
('Watermelon',    2,  60.00,  30, '🍉'),
-- Dairy
('Whole Milk',    3,  60.00, 200, '🥛'),
('Cheese',        3, 180.00,  50, '🧀'),
('Butter',        3, 120.00,  70, '🧈'),
('Yogurt',        3,  45.00,  80, '🍦'),
-- Bakery
('Bread',         4,  45.00, 100, '🍞'),
('Croissant',     4,  35.00,  40, '🥐'),
('Cake',          4, 350.00,  15, '🎂'),
-- Meat & Fish
('Chicken',       5, 250.00,  60, '🍗'),
('Fish Fillet',   5, 300.00,  40, '🐟'),
('Eggs (12 pack)',5, 110.00, 100, '🥚'),
-- Beverages
('Orange Juice',  6,  90.00,  80, '🧃'),
('Cola 2L',       6,  70.00, 120, '🥤'),
('Water 1L',      6,  20.00, 200, '💧'),
('Green Tea',     6,  55.00,  60, '🍵'),
-- Household
('Broom',         7,  85.00,  30, '🧹'),
('Dish Soap',     7,  55.00,   8, '🧴'),
('Trash Bags',    7,  40.00,  50, '🗑️'),
-- Snacks
('Chips',         8,  30.00, 200, '🍟'),
('Biscuits',      8,  25.00, 150, '🍪'),
('Popcorn',       8,  40.00,  80, '🍿');

-- ════════════════════════════════════════════════════════════
--  SAMPLE DATA: Demo Customer
--  Email: demo@freshmart.com  |  Password: demo1234
-- ════════════════════════════════════════════════════════════
INSERT INTO `customers` (`name`, `email`, `phone`, `address`, `password`) VALUES
(
  'Demo User',
  'demo@freshmart.com',
  '9876543210',
  '123, Demo Street, Chennai, Tamil Nadu',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
  -- password = "demo1234" (bcrypt hash)
);

-- ════════════════════════════════════════════════════════════
--  VERIFY: Quick check queries (optional — run manually)
-- ════════════════════════════════════════════════════════════
-- SELECT * FROM categories;
-- SELECT p.*, c.name AS category FROM products p JOIN categories c ON p.category_id = c.id;
-- SELECT * FROM customers;

-- ════════════════════════════════════════════════════════════
--  DONE ✅
--  Admin Login  →  username: admin   password: admin123
--  Demo Login   →  email: demo@freshmart.com  password: demo1234
-- ════════════════════════════════════════════════════════════