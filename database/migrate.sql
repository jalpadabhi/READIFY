-- ============================================================
-- READIFY: Full System Enhancement Migration
-- Run this in phpMyAdmin or MySQL CLI
-- Safe to re-run — uses IF NOT EXISTS / IF NOT checks
-- ============================================================

-- ============================================================
-- 1. BOOKS TABLE — Add stock column (#17)
-- ============================================================
ALTER TABLE books ADD COLUMN IF NOT EXISTS stock INT DEFAULT 50 AFTER purchase_count;

-- Set random stock 45-60 for existing books
UPDATE books SET stock = FLOOR(45 + RAND() * 16) WHERE stock IS NULL OR stock = 0 OR stock = 50;

-- ============================================================
-- 2. BOOKS TABLE — ensure delete_request column exists (#5)
-- ============================================================
ALTER TABLE books ADD COLUMN IF NOT EXISTS delete_request TINYINT(1) DEFAULT 0;

-- ============================================================
-- 3. BOOKS TABLE — extra columns for book details
-- ============================================================
ALTER TABLE books ADD COLUMN IF NOT EXISTS publisher_name VARCHAR(255) DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS pages INT DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS isbn VARCHAR(30) DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS reader_count INT DEFAULT 0;

-- ============================================================
-- 4. WRITER_APPLICATIONS — Commission & Admin Management (#8, #21)
-- ============================================================
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) DEFAULT 80.00;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS is_blocked TINYINT(1) DEFAULT 0;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS total_books_sold INT DEFAULT 0;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS total_revenue DECIMAL(12,2) DEFAULT 0.00;

-- ============================================================
-- 5. USERS TABLE — Email OTP Verification (#10)
-- ============================================================
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) DEFAULT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_expiry DATETIME DEFAULT NULL;

-- Mark existing users as verified (backward compatibility)
UPDATE users SET email_verified = 1 WHERE email_verified = 0 AND id > 0;

-- ============================================================
-- 6. BOOK_READS TABLE — Fix #9 Error
-- ============================================================
CREATE TABLE IF NOT EXISTS book_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_page INT DEFAULT 0,
    progress DECIMAL(5,2) DEFAULT 0.00,
    UNIQUE KEY unique_read (user_id, book_id),
    INDEX idx_book_id (book_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 7. SUBSCRIPTION_PAYMENTS TABLE — Razorpay subscription (#15)
-- ============================================================
CREATE TABLE IF NOT EXISTS subscription_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT DEFAULT NULL,
    plan_name VARCHAR(50) NOT NULL,
    plan_type VARCHAR(20) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    razorpay_order_id VARCHAR(100) DEFAULT NULL,
    razorpay_payment_id VARCHAR(100) DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 8. Ensure writer_wallet table exists
-- ============================================================
CREATE TABLE IF NOT EXISTS writer_wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    writer_id INT NOT NULL,
    order_id INT NOT NULL,
    book_id INT DEFAULT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    commission_rate DECIMAL(5,2) NOT NULL DEFAULT 80.00,
    status ENUM('Holding','Available','Withdrawn') DEFAULT 'Holding',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    available_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_writer_id (writer_id),
    INDEX idx_order_id (order_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 9. Ensure writer_requests table exists
-- ============================================================
CREATE TABLE IF NOT EXISTS writer_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    writer_id INT NOT NULL,
    book_id INT DEFAULT NULL,
    request_type ENUM('add','update','delete') NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    admin_note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_writer (writer_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 10. Ensure withdraw_requests table exists
-- ============================================================
CREATE TABLE IF NOT EXISTS withdraw_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    writer_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(20) DEFAULT 'upi',
    upi_id VARCHAR(100) DEFAULT NULL,
    bank_name VARCHAR(100) DEFAULT NULL,
    bank_account VARCHAR(50) DEFAULT NULL,
    bank_ifsc VARCHAR(20) DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    admin_note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_writer (writer_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 11. Ensure book_reviews table exists
-- ============================================================
CREATE TABLE IF NOT EXISTS book_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (user_id, book_id),
    INDEX idx_book_id (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 12. Ensure order_tracking table exists
-- ============================================================
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status ENUM('processing','shipped','out_for_delivery','near_location','delivered') DEFAULT 'processing',
    latitude DECIMAL(10,8) DEFAULT 28.6139,
    longitude DECIMAL(11,8) DEFAULT 77.2090,
    current_location VARCHAR(255) DEFAULT 'Warehouse',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 13. Ensure orders table has needed columns
-- ============================================================
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'cod';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'pending';

-- ============================================================
-- 14. Ensure payments table has needed columns
-- ============================================================
ALTER TABLE payments ADD COLUMN IF NOT EXISTS user_id INT DEFAULT NULL;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) DEFAULT 'cod';

-- ============================================================
-- 15. Writer application extra columns
-- ============================================================
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS country VARCHAR(100) DEFAULT NULL;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS zone_code VARCHAR(20) DEFAULT NULL;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL;

-- ============================================================
-- DONE — All migrations applied safely
-- ============================================================

ALTER TABLE `orders` ADD COLUMN `order_status` VARCHAR(20) DEFAULT 'PENDING';

ALTER TABLE `orders` ADD COLUMN `shipped_date` DATETIME DEFAULT NULL;

ALTER TABLE `orders` ADD COLUMN `delivered_date` DATETIME DEFAULT NULL;

ALTER TABLE `orders` ADD COLUMN `tracking_stage` INT DEFAULT 0;

ALTER TABLE `orders` ADD COLUMN `last_updated_time` DATETIME DEFAULT NULL;

UPDATE `orders`
SET `order_status` = 'SHIPPED',
    `shipped_date` = `created_at`,
    `tracking_stage` = 0
WHERE `status` = 'shipped'
  AND (`order_status` IS NULL OR `order_status` = 'PENDING');

UPDATE `orders`
SET `order_status` = 'DELIVERED',
    `tracking_stage` = 4,
    `delivered_date` = `created_at`
WHERE (`status` = 'completed' OR `status` = 'delivered')
  AND (`order_status` IS NULL OR `order_status` = 'PENDING');

-- ============================================================
-- COMMENT SYSTEM TABLES
-- ============================================================

-- Comments table (nested via parent_id)
CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `parent_id` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_book (`book_id`),
    INDEX idx_parent (`parent_id`),
    INDEX idx_user (`user_id`),
    INDEX idx_created (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Comment likes/dislikes
CREATE TABLE IF NOT EXISTS `comment_likes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `comment_id` INT NOT NULL,
    `type` ENUM('like','dislike') NOT NULL,
    UNIQUE KEY `unique_reaction` (`user_id`, `comment_id`),
    INDEX idx_comment (`comment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CHAT SYSTEM TABLES
-- ============================================================

-- Chats table (admin <-> writer messaging)
CREATE TABLE IF NOT EXISTS `chats` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `sender_role` ENUM('admin','writer') NOT NULL,
    `receiver_id` INT NOT NULL,
    `receiver_role` ENUM('admin','writer') NOT NULL,
    `message` TEXT NOT NULL,
    `is_seen` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sender (`sender_id`, `sender_role`),
    INDEX idx_receiver (`receiver_id`, `receiver_role`),
    INDEX idx_conversation (`sender_id`, `receiver_id`),
    INDEX idx_seen (`is_seen`),
    INDEX idx_created (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Chat tokens (pre-approval temp access)
CREATE TABLE IF NOT EXISTS `chat_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `writer_id` INT NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME NOT NULL,
    `used` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (`token`),
    INDEX idx_writer (`writer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Online status columns
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `last_seen` DATETIME DEFAULT NULL;
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `last_seen` DATETIME DEFAULT NULL;

-- ============================================================
-- LIBRARY QUERY OPTIMIZATION
-- ============================================================
-- Optimize user_library queries for purchased books lookup
ALTER TABLE `user_library` ADD INDEX IF NOT EXISTS `idx_user_purchased` (`user_id`, `is_purchased`);

-- ============================================================
-- BOOK READS TRACKING (for reader analytics)
-- ============================================================
CREATE TABLE IF NOT EXISTS `book_reads` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `read_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`),
  INDEX `idx_book_reads_user` (`user_id`),
  INDEX `idx_book_reads_book` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEARCH HISTORY (for personalized recommendations)
-- ============================================================
CREATE TABLE IF NOT EXISTS `search_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `search_term` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_search` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
