-- ====================================================
-- Readify: Order Tracking + Writer Wallet Migration
-- Run this in phpMyAdmin or MySQL CLI
-- ====================================================

-- 1. Add latitude, longitude, payment_method, payment_status to orders
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) DEFAULT NULL AFTER status,
  ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) DEFAULT NULL AFTER latitude,
  ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'cod' AFTER longitude,
  ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'pending' AFTER payment_method;

-- 2. Create delivery_tracking table
CREATE TABLE IF NOT EXISTS delivery_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_order_id (order_id)
);

-- 3. Create writer_wallet table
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
);

-- 4. Add payment details columns to withdraw_requests
ALTER TABLE withdraw_requests
  ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'upi' AFTER amount,
  ADD COLUMN IF NOT EXISTS upi_id VARCHAR(100) DEFAULT NULL AFTER payment_method,
  ADD COLUMN IF NOT EXISTS bank_name VARCHAR(100) DEFAULT NULL AFTER upi_id,
  ADD COLUMN IF NOT EXISTS bank_account VARCHAR(50) DEFAULT NULL AFTER bank_name,
  ADD COLUMN IF NOT EXISTS bank_ifsc VARCHAR(20) DEFAULT NULL AFTER bank_account;
