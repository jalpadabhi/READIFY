-- ============================================
-- READIFY — Subscription Earning System Migration
-- reading_history + writer_earnings tables
-- ============================================

-- 1. Reading History — tracks first-time reads (one entry per user+book)
CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `counted` TINYINT(1) DEFAULT 1 COMMENT '1 = counted for earning',
  `read_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`),
  INDEX `idx_book_id` (`book_id`),
  INDEX `idx_read_date` (`read_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Writer Earnings — subscription-based earning records
CREATE TABLE IF NOT EXISTS `writer_earnings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `writer_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `subscription_id` INT NOT NULL,
  `plan_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `max_books` INT NOT NULL DEFAULT 1,
  `per_book_value` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `earning_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Writer share (65%)',
  `platform_share` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Platform share (35%)',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_earning` (`user_id`, `book_id`, `subscription_id`),
  INDEX `idx_writer_id` (`writer_id`),
  INDEX `idx_book_id` (`book_id`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
