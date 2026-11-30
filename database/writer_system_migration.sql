-- ============================================
-- WRITER APPLICATION 3-STAGE SYSTEM MIGRATION
-- Run this in phpMyAdmin on bookstore database
-- ============================================
USE bookstore;

-- 1. Add new columns to writer_applications for 3-stage flow
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `pen_name` VARCHAR(150) DEFAULT NULL AFTER `profile_image`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) DEFAULT NULL AFTER `pen_name`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `address` TEXT DEFAULT NULL AFTER `phone`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `book_name` VARCHAR(255) DEFAULT NULL AFTER `address`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `book_description` TEXT DEFAULT NULL AFTER `book_name`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `price` DECIMAL(10,2) DEFAULT NULL AFTER `book_description`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `pdf_file` VARCHAR(255) DEFAULT NULL AFTER `price`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `cover_image` VARCHAR(255) DEFAULT NULL AFTER `pdf_file`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `upi_id` VARCHAR(100) DEFAULT NULL AFTER `cover_image`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `experience` TEXT DEFAULT NULL AFTER `upi_id`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `google_id` VARCHAR(255) DEFAULT NULL AFTER `experience`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `application_step` TINYINT DEFAULT 1 AFTER `google_id`;
ALTER TABLE `writer_applications` ADD COLUMN IF NOT EXISTS `agreed_terms` TINYINT(1) DEFAULT 0 AFTER `application_step`;

-- 2. Password reset tokens table
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `user_type` ENUM('user','writer','admin') DEFAULT 'user',
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_token` (`token`),
  INDEX `idx_email` (`email`)
) ENGINE=InnoDB;
