-- ============================================
-- READIFY — Subscription + Library Migration
-- 3-Tier Credit-Based Subscription System
-- ============================================

-- 1. Modify subscriptions plan_name to support 3 tiers
ALTER TABLE `subscriptions` 
  MODIFY COLUMN `plan_name` VARCHAR(20) NOT NULL DEFAULT 'basic';

-- 2. Add credit tracking columns to subscriptions
ALTER TABLE `subscriptions` 
  ADD COLUMN IF NOT EXISTS `books_used` INT DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `books_limit` INT DEFAULT 3,
  ADD COLUMN IF NOT EXISTS `price_limit` DECIMAL(10,2) DEFAULT 760.00;

-- 3. Ensure users subscription_plan supports 3 tiers
ALTER TABLE `users` 
  MODIFY COLUMN `subscription_plan` VARCHAR(20) DEFAULT NULL;

-- 4. Enhance user_library table with purchase/subscription/download tracking
ALTER TABLE `user_library`
  ADD COLUMN IF NOT EXISTS `is_purchased` TINYINT(1) DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `is_subscription` TINYINT(1) DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `is_downloaded` TINYINT(1) DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `download_date` DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `subscription_id` INT DEFAULT NULL;

-- 5. Subscription books tracking (which books user accessed via subscription)
CREATE TABLE IF NOT EXISTS `subscription_books` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subscription_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `accessed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_sub_book` (`subscription_id`, `book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Auto-map existing subscribers to new tiers
-- Old 'standard' → new 'basic' (lowest tier)
-- Old 'premium' → new 'premium' (highest tier)
UPDATE `users` SET `subscription_plan` = 'basic' WHERE `subscription_plan` = 'standard';
UPDATE `subscriptions` SET `plan_name` = 'basic', `books_limit` = 3, `price_limit` = 760.00 
  WHERE `plan_name` = 'standard' AND `status` = 'active';
UPDATE `subscriptions` SET `books_limit` = 8, `price_limit` = 1000.00 
  WHERE `plan_name` = 'premium' AND `status` = 'active';

-- 7. Mark existing purchased books in user_library
UPDATE `user_library` ul 
  JOIN (
    SELECT DISTINCT oi.book_id, o.user_id
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE o.payment_status = 'completed' OR o.payment_method = 'cod'
  ) AS purchases ON ul.user_id = purchases.user_id AND ul.book_id = purchases.book_id
SET ul.is_purchased = 1;

-- 8. Remove plan_type column requirement (monthly only now)
-- Keep the column for backward compat but default to monthly
ALTER TABLE `subscriptions` 
  MODIFY COLUMN `plan_type` VARCHAR(20) NOT NULL DEFAULT 'monthly';
