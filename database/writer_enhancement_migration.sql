-- ============================================
-- READIFY: WRITER SYSTEM ENHANCEMENT MIGRATION
-- Run this MANUALLY in phpMyAdmin on bookstore database
-- Safe to run multiple times (uses IF NOT EXISTS)
-- ============================================

USE bookstore;

-- ============================================
-- 1. Add new columns to books table
-- publisher_name, pages, isbn for 2-step book form
-- reader_count for reader tracking
-- ============================================
ALTER TABLE books ADD COLUMN IF NOT EXISTS publisher_name VARCHAR(255) DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS pages INT DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS isbn VARCHAR(30) DEFAULT NULL;
ALTER TABLE books ADD COLUMN IF NOT EXISTS reader_count INT DEFAULT 0;

-- ============================================
-- 2. Reader Tracking Table (Advanced)
-- Tracks which users read which books
-- ============================================
CREATE TABLE IF NOT EXISTS book_reads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_read (user_id, book_id),
  INDEX idx_book_id (book_id),
  INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- ============================================
-- 3. Ensure writer_wallet table exists
-- (already created in setup_tables.sql but ensure it)
-- ============================================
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
) ENGINE=InnoDB;

-- ============================================
-- 4. Ensure withdraw_requests table exists
-- ============================================
CREATE TABLE IF NOT EXISTS withdraw_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  writer_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(20) DEFAULT 'upi',
  upi_id VARCHAR(100) DEFAULT NULL,
  bank_name VARCHAR(100) DEFAULT NULL,
  bank_account VARCHAR(50) DEFAULT NULL,
  bank_ifsc VARCHAR(20) DEFAULT NULL,
  status ENUM('pending','completed','rejected') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  processed_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_writer_id (writer_id)
) ENGINE=InnoDB;

-- ============================================
-- 5. Ensure book_reviews table exists
-- ============================================
CREATE TABLE IF NOT EXISTS book_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  review_text TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_review (user_id, book_id),
  INDEX idx_book_id (book_id)
) ENGINE=InnoDB;

-- ============================================
-- 6. Ensure writer_requests table exists
-- ============================================
CREATE TABLE IF NOT EXISTS writer_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  writer_id INT NOT NULL,
  book_id INT DEFAULT NULL,
  request_type ENUM('add','update','delete','withdraw') NOT NULL,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_writer_id (writer_id)
) ENGINE=InnoDB;

-- ============================================
-- 7. Ensure order_tracking table exists
-- ============================================
CREATE TABLE IF NOT EXISTS order_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  status ENUM('processing','shipped','out_for_delivery','near_location','delivered') DEFAULT 'processing',
  latitude DECIMAL(10,8) DEFAULT 28.6139,
  longitude DECIMAL(11,8) DEFAULT 77.2090,
  current_location VARCHAR(255) DEFAULT 'Warehouse',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_order_id (order_id)
) ENGINE=InnoDB;

-- ============================================
-- 8. Ensure orders table has needed columns
-- ============================================
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'cod';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'pending';

-- ============================================
-- 9. Ensure payments table has needed columns
-- ============================================
ALTER TABLE payments ADD COLUMN IF NOT EXISTS user_id INT DEFAULT NULL;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) DEFAULT 'cod';

-- ============================================
-- 10. Add missing columns to writer_applications 
-- (ensure step2 fields exist)
-- ============================================
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS country VARCHAR(100) DEFAULT NULL;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS zone_code VARCHAR(20) DEFAULT NULL;
ALTER TABLE writer_applications ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL;

-- ============================================
-- DONE! All tables and columns are ready.
-- ============================================
