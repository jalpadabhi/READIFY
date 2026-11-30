-- ============================================
-- READIFY BOOK MARKETPLACE — DATABASE MIGRATION
-- Run this in phpMyAdmin on your bookstore database
-- ============================================

-- -- 1. Wishlist table
-- CREATE TABLE IF NOT EXISTS `wishlist` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT NOT NULL,
--   `book_id` INT NOT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   UNIQUE KEY `unique_wish` (`user_id`, `book_id`)
-- ) ENGINE=InnoDB;

-- -- 2. Writer applications (registration → approval flow)
-- CREATE TABLE IF NOT EXISTS `writer_applications` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `full_name` VARCHAR(150) NOT NULL,
--   `email` VARCHAR(150) NOT NULL UNIQUE,
--   `password` VARCHAR(255) NOT NULL,
--   `mobile` VARCHAR(15),
--   `bio` TEXT,
--   `social_links` TEXT,
--   `profile_image` VARCHAR(255) DEFAULT NULL,
--   `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
--   `admin_note` TEXT DEFAULT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- 3. Notifications
-- CREATE TABLE IF NOT EXISTS `notifications` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT DEFAULT NULL,
--   `writer_id` INT DEFAULT NULL,
--   `type` VARCHAR(50) NOT NULL DEFAULT 'info',
--   `title` VARCHAR(255) NOT NULL,
--   `message` TEXT NOT NULL,
--   `is_read` TINYINT(1) DEFAULT 0,
--   `link` VARCHAR(255) DEFAULT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- 4. Book reviews
-- CREATE TABLE IF NOT EXISTS `book_reviews` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT NOT NULL,
--   `book_id` INT NOT NULL,
--   `rating` TINYINT NOT NULL DEFAULT 5,
--   `review_text` TEXT,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   UNIQUE KEY `unique_review` (`user_id`, `book_id`)
-- ) ENGINE=InnoDB;

-- -- 5. Recently viewed
-- CREATE TABLE IF NOT EXISTS `recently_viewed` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT NOT NULL,
--   `book_id` INT NOT NULL,
--   `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--   UNIQUE KEY `unique_view` (`user_id`, `book_id`)
-- ) ENGINE=InnoDB;

-- -- 6. Withdraw requests
-- CREATE TABLE IF NOT EXISTS `withdraw_requests` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `writer_id` INT NOT NULL,
--   `amount` DECIMAL(10,2) NOT NULL,
--   `status` ENUM('pending','completed','rejected') DEFAULT 'pending',
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   `processed_at` TIMESTAMP NULL
-- ) ENGINE=InnoDB;

-- -- 7. Order tracking (delivery simulation)
-- CREATE TABLE IF NOT EXISTS `order_tracking` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `order_id` INT NOT NULL,
--   `status` ENUM('processing','shipped','out_for_delivery','near_location','delivered') DEFAULT 'processing',
--   `latitude` DECIMAL(10,8) DEFAULT 28.6139,
--   `longitude` DECIMAL(11,8) DEFAULT 77.2090,
--   `current_location` VARCHAR(255) DEFAULT 'Warehouse',
--   `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- 8. Chatbot logs
-- CREATE TABLE IF NOT EXISTS `chatbot_logs` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT DEFAULT NULL,
--   `question` TEXT NOT NULL,
--   `answer` TEXT NOT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- 9. Add columns to users
-- ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `profile_image` VARCHAR(255) DEFAULT NULL;

-- -- 10. Add columns to books for writer uploads
-- ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `writer_id` INT DEFAULT NULL;
-- ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `status` ENUM('pending','approved','rejected') DEFAULT 'approved';
-- ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `pdf_file` VARCHAR(255) DEFAULT NULL;
-- ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `description` TEXT DEFAULT NULL;

-- -- 11. Admins table
-- CREATE TABLE IF NOT EXISTS `admins` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `name` VARCHAR(150) NOT NULL,
--   `email` VARCHAR(150) NOT NULL UNIQUE,
--   `password` VARCHAR(255) NOT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- Default admin account (password: admin123)
-- INSERT IGNORE INTO `admins` (`name`, `email`, `password`) VALUES
-- ('Admin', 'admin@readify.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- $2y$10$IrJRo8IZZU.Nrg9ReOIuVeTc/Ol1Bb1IbhGwkcitR0f...

-- -- 12. Add status column to users for block/unblock
-- ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `status` VARCHAR(20) DEFAULT 'active';

-- -- 13. Google OAuth support
-- ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `google_id` VARCHAR(255) DEFAULT NULL;

-- -- 14. Cart table
-- CREATE TABLE IF NOT EXISTS `cart` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT NOT NULL,
--   `book_id` INT NOT NULL,
--   `quantity` INT DEFAULT 1,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   UNIQUE KEY `unique_cart_item` (`user_id`,`book_id`)
-- ) ENGINE=InnoDB;

-- -- 15. Emails log table
-- CREATE TABLE IF NOT EXISTS `emails_log` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT DEFAULT NULL,
--   `email` VARCHAR(255) NOT NULL,
--   `subject` VARCHAR(500) NOT NULL,
--   `message` TEXT NOT NULL,
--   `status` ENUM('sent','failed') DEFAULT 'sent',
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- -- 16. Expand books status for full lifecycle
-- ALTER TABLE `books` MODIFY COLUMN `status` VARCHAR(30) DEFAULT 'approved';

-- -- 17. Add delete_request column to books
-- ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `delete_request` TINYINT(1) DEFAULT 0;

-- -- 18. Fix admin password for Admin_Readify@123
-- UPDATE `admins` SET `password` = '$2y$10$IrJRo8IZZU.Nrg9ReOIuVeTc/Ol1Bb1IbhGwkcitR0fCe8MC55tE.' WHERE `email` = 'admin@readify.com';

-- -- 19. Insert admin if not exists (with correct password)
-- INSERT IGNORE INTO `admins` (`name`, `email`, `password`) VALUES
-- ('Admin', 'admin@readify.com', '$2y$10$IrJRo8IZZU.Nrg9ReOIuVeTc/Ol1Bb1IbhGwkcitR0fCe8MC55tE.');

-- -- 20. Add user_id and payment_method columns to payments table
-- ALTER TABLE `payments` ADD COLUMN IF NOT EXISTS `user_id` INT DEFAULT NULL AFTER `id`;
-- ALTER TABLE `payments` ADD COLUMN IF NOT EXISTS `order_id` INT DEFAULT NULL AFTER `user_id`;
-- ALTER TABLE `payments` ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(50) DEFAULT 'cod' AFTER `razorpay_payment_id`;

-- -- 21. Subscribers table (for notification system)
-- CREATE TABLE IF NOT EXISTS `subscribers` (
--   `id` INT AUTO_INCREMENT PRIMARY KEY,
--   `user_id` INT NOT NULL,
--   `email` VARCHAR(255) NOT NULL,
--   `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--   UNIQUE KEY `unique_sub` (`user_id`)
-- ) ENGINE=InnoDB;


-- ============================================
-- 22. writer_applications table columns
-- ============================================
-- ALTER TABLE writer_applications 
-- ADD COLUMN country VARCHAR(100) DEFAULT NULL,
-- ADD COLUMN zone_code VARCHAR(20) DEFAULT NULL,
-- ADD COLUMN city VARCHAR(100) DEFAULT NULL;

-- -- ============================================
-- -- 23. writer_requests table
-- -- ============================================
-- CREATE TABLE IF NOT EXISTS writer_requests (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     writer_id INT NOT NULL,
--     book_id INT DEFAULT NULL,
--     request_type ENUM('add','update','delete','withdraw') NOT NULL,
--     status ENUM('pending','approved','rejected') DEFAULT 'pending',
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- -- ============================================
-- -- 24. notifications table (full structure)
-- -- ============================================
-- CREATE TABLE IF NOT EXISTS notifications (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     user_id INT DEFAULT NULL,
--     writer_id INT DEFAULT NULL,
--     type VARCHAR(50) DEFAULT 'info',
--     title VARCHAR(255) DEFAULT NULL,
--     message TEXT,
--     link VARCHAR(500) DEFAULT NULL,
--     is_read TINYINT(1) DEFAULT 0,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- -- 25 Add missing columns (safe if not exists)
-- -- ALTER TABLE notifications 
-- -- ADD COLUMN title VARCHAR(255) DEFAULT NULL,
-- -- ADD COLUMN writer_id INT DEFAULT NULL,
-- -- ADD COLUMN type VARCHAR(50) DEFAULT 'info',
-- -- ADD COLUMN link VARCHAR(500) DEFAULT NULL,
-- -- ADD COLUMN is_read TINYINT(1) DEFAULT 0;

-- -- ============================================
-- -- 26. books table pdf column
-- -- ============================================
-- ALTER TABLE books 
-- ADD COLUMN pdf_file VARCHAR(500) DEFAULT NULL;

-- ============================================
-- 27. books table access_type column (standard / premium)
-- ============================================
ALTER TABLE books 
ADD COLUMN IF NOT EXISTS access_type ENUM('standard','premium') DEFAULT NULL;

-- ============================================
-- 28. subscriptions table
-- ============================================
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `plan_name` ENUM('standard','premium') NOT NULL,
  `plan_type` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `price` DECIMAL(10,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('active','expired') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- 29. users table subscription columns
-- ============================================
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `subscription_plan` VARCHAR(20) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `subscription_expiry` DATE DEFAULT NULL;

-- ============================================
-- 30. user_library table (My Library + Last Opened)
-- ============================================
CREATE TABLE IF NOT EXISTS `user_library` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `last_opened` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`)
) ENGINE=InnoDB;

-- ============================================
-- 31. Set pdf_file paths for books that have PDFs
-- Maps book titles to actual PDF files in assets/book_pdf/
-- ============================================
UPDATE books SET pdf_file = '../assets/book_pdf/1984.pdf' WHERE title LIKE '%1984%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/A Tale of Two Cities.pdf' WHERE title LIKE '%Tale of Two Cities%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Crime and Punishment.pdf' WHERE title LIKE '%Crime and Punishment%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Don Quixote.pdf' WHERE title LIKE '%Don Quixote%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Dracula.pdf' WHERE title LIKE '%Dracula%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Frankenstein.pdf' WHERE title LIKE '%Frankenstein%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Harry Potter.pdf' WHERE title LIKE '%Harry Potter%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Jane Eyre.pdf' WHERE title LIKE '%Jane Eyre%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Moby-Dick.pdf' WHERE title LIKE '%Moby%Dick%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Pride and Prejudice.pdf' WHERE title LIKE '%Pride and Prejudice%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/She A History of Adventure.pdf' WHERE title LIKE '%She%History%Adventure%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Adventures of Sherlock Holmes.pdf' WHERE title LIKE '%Adventures of Sherlock%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Catcher in the Rye.pdf' WHERE title LIKE '%Catcher in the Rye%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Great Gatsby.pdf' WHERE title LIKE '%Great Gatsby%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Hound of the Baskervilles.pdf' WHERE title LIKE '%Hound of the Baskervilles%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Little Prince.pdf' WHERE title LIKE '%Little Prince%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/To Kill a Mockingbird.pdf' WHERE title LIKE '%Kill a Mockingbird%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/War and Peace.pdf' WHERE title LIKE '%War and Peace%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/Wuthering Heights.pdf' WHERE title LIKE '%Wuthering Heights%' AND pdf_file IS NULL;
UPDATE books SET pdf_file = '../assets/book_pdf/The Lord of the Rings.pdf' WHERE title = 'The Lord of the Rings';
UPDATE books SET pdf_file = '../assets/book_pdf/And Then There Were None.pdf' WHERE title = 'And Then There Were None';
UPDATE books SET pdf_file = '../assets/book_pdf/The Shining.pdf' WHERE title = 'The Shining';
UPDATE books SET pdf_file = '../assets/book_pdf/Pet Sematary.pdf' WHERE title = 'Pet Sematary';
UPDATE books SET pdf_file = '../assets/book_pdf/Bird Box.pdf' WHERE title = 'Bird Box';
UPDATE books SET pdf_file = '../assets/book_pdf/The Girl with the Dragon Tattoo.pdf' WHERE title = 'The Girl with the Dragon Tattoo';
UPDATE books SET pdf_file = '../assets/book_pdf/The Da Vinci Code.pdf' WHERE title = 'The Da Vinci Code';
UPDATE books SET pdf_file = '../assets/book_pdf/Gone Girl.pdf' WHERE title = 'Gone Girl';
UPDATE books SET pdf_file = '../assets/book_pdf/The Murder of Roger Ackroyd.pdf' WHERE title = 'The Murder of Roger Ackroyd';
UPDATE books SET pdf_file = '../assets/book_pdf/The Maltese Falcon.pdf' WHERE title = 'The Maltese Falcon'; 
UPDATE books SET pdf_file = '../assets/book_pdf/Shutter Island.pdf' WHERE title = 'Shutter Island';
UPDATE books SET pdf_file = '../assets/book_pdf/The Name of the Rose.pdf' WHERE title = 'The Name of the Rose';
UPDATE books SET pdf_file = '../assets/book_pdf/Pride and Prejudice.pdf' WHERE title = 'Pride and Prejudice';
UPDATE books SET pdf_file = '../assets/book_pdf/The Great Gatsby.pdf' WHERE title = 'The Great Gatsby';
UPDATE books SET pdf_file = '../assets/book_pdf/Jane Eyre.pdf' WHERE title = 'Jane Eyre';
UPDATE books SET pdf_file = '../assets/book_pdf/Moby-Dick.pdf' WHERE title = 'Moby-Dick';
UPDATE books SET pdf_file = '../assets/book_pdf/War and Peace.pdf' WHERE title = 'War and Peace';
UPDATE books SET pdf_file = '../assets/book_pdf/Wuthering Heights.pdf' WHERE title = 'Wuthering Heights';
UPDATE books SET pdf_file = '../assets/book_pdf/Crime and Punishment.pdf' WHERE title = 'Crime and Punishment';
UPDATE books SET pdf_file = '../assets/book_pdf/Don Quixote.pdf' WHERE title = 'Don Quixote';
UPDATE books SET pdf_file = '../assets/book_pdf/A Tale of Two Cities.pdf' WHERE title = 'A Tale of Two Cities';
UPDATE books SET pdf_file = '../assets/book_pdf/The Little Prince.pdf' WHERE title = 'The Little Prince';
UPDATE books SET pdf_file = '../assets/book_pdf/She A History of Adventure.pdf' WHERE title = 'She: A History of Adventure';
UPDATE books SET pdf_file = '../assets/book_pdf/The Hound of the Baskervilles.pdf' WHERE title = 'The Hound of the Baskervilles';
UPDATE books SET pdf_file = '../assets/book_pdf/The Adventures of Sherlock Holmes.pdf' WHERE title = 'The Adventures of Sherlock Holmes';
UPDATE books SET pdf_file = '../assets/book_pdf/Dracula.pdf' WHERE title = 'Dracula';
UPDATE books SET pdf_file = '../assets/book_pdf/Frankenstein.pdf' WHERE title = 'Frankenstein';
UPDATE books SET pdf_file = '../assets/book_pdf/To Kill a Mockingbird.pdf' WHERE title = 'To Kill a Mockingbird';
UPDATE books SET pdf_file = '../assets/book_pdf/1984.pdf' WHERE title = '1984';
UPDATE books SET pdf_file = '../assets/book_pdf/The Catcher in the Rye.pdf' WHERE title = 'The Catcher in the Rye';




-- ============================================
-- 32. Auto-classify books: Standard vs Premium
-- First set ALL books with PDF as standard
-- Then upgrade top 8 (by purchase_count + rate) to premium
-- ============================================
UPDATE books SET access_type = 'standard' WHERE pdf_file IS NOT NULL;

UPDATE books SET access_type = 'premium' 
WHERE id IN (
    SELECT id FROM (
        SELECT id FROM books 
        WHERE pdf_file IS NOT NULL 
        ORDER BY (COALESCE(purchase_count,0) + COALESCE(rate,0)) DESC 
        LIMIT 8
    ) AS top_books
);

-- ============================================
-- 33. password_reset_tokens table (if not exists)
-- ============================================
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `user_type` VARCHAR(20) DEFAULT 'user',
  `used` TINYINT(1) DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- 34. Add price column to cart if missing
-- ============================================
ALTER TABLE `cart` ADD COLUMN IF NOT EXISTS `price` DECIMAL(10,2) DEFAULT 0;

-- ============================================
-- 35. Re-classify access_type: top 8 = premium, rest = standard
-- Run this AFTER the pdf_file updates above
-- ============================================
UPDATE books SET access_type = 'standard' WHERE pdf_file IS NOT NULL;

UPDATE books SET access_type = 'premium' 
WHERE id IN (
    SELECT id FROM (
        SELECT id FROM books 
        WHERE pdf_file IS NOT NULL 
        ORDER BY (COALESCE(purchase_count,0) + COALESCE(rate,0)) DESC 
        LIMIT 8
    ) AS top_premium_books
);

-- Books without PDF have no access_type
UPDATE books SET access_type = NULL WHERE pdf_file IS NULL;

-- ============================================
-- 36. Order Tracking System — Persistent Backend-Driven
-- Add tracking fields to orders table
-- ============================================
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `order_status` VARCHAR(20) DEFAULT 'PENDING';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipped_date` DATETIME DEFAULT NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `delivered_date` DATETIME DEFAULT NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `tracking_stage` INT DEFAULT 0;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `last_updated_time` DATETIME DEFAULT NULL;

-- Sync existing shipped orders
UPDATE `orders` SET `order_status` = 'SHIPPED', `shipped_date` = `created_at`, `tracking_stage` = 0 WHERE `status` = 'shipped' AND `order_status` = 'PENDING';
UPDATE `orders` SET `order_status` = 'DELIVERED', `tracking_stage` = 4, `delivered_date` = `created_at` WHERE (`status` = 'completed' OR `status` = 'delivered') AND `order_status` = 'PENDING';

-- ============================================
-- 37. Instant Payment Distribution System
-- Ensures writer_wallet table exists for instant book buy earnings
-- Ensures writer_earnings table exists for subscription earnings
-- Adds index on orders.payment_status for instant lookups
-- ============================================

-- Ensure writer_wallet table exists
CREATE TABLE IF NOT EXISTS `writer_wallet` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `writer_id` INT NOT NULL,
  `order_id` INT DEFAULT NULL,
  `book_id` INT DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 80.00,
  `status` ENUM('Holding','Available','Withdrawn') DEFAULT 'Holding',
  `available_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_writer_id` (`writer_id`),
  INDEX `idx_order_book` (`order_id`, `book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure writer_earnings table exists (subscription reads)
CREATE TABLE IF NOT EXISTS `writer_earnings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `writer_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `subscription_id` INT NOT NULL,
  `plan_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `max_books` INT NOT NULL DEFAULT 1,
  `per_book_value` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `earning_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `platform_share` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_earning` (`user_id`, `book_id`, `subscription_id`),
  INDEX `idx_writer_id` (`writer_id`),
  INDEX `idx_book_id` (`book_id`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure reading_history table exists
CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `counted` TINYINT(1) DEFAULT 1,
  `read_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`),
  INDEX `idx_book_id` (`book_id`),
  INDEX `idx_read_date` (`read_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- payment_status

-- Ensure subscription_payments table exists
CREATE TABLE IF NOT EXISTS `subscription_payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `plan_name` VARCHAR(20) NOT NULL,
  `plan_type` VARCHAR(20) DEFAULT 'monthly',
  `amount` DECIMAL(10,2) NOT NULL,
  `razorpay_order_id` VARCHAR(255) DEFAULT NULL,
  `razorpay_payment_id` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'completed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add index on payment_status for instant payment queries
-- (safe to run even if index already exists — will just warn)
ALTER TABLE `orders` ADD INDEX IF NOT EXISTS `idx_payment_status` (`payment_status`);

-- Backfill: Create wallet entries for completed paid orders that don't have wallet entries yet
-- This ensures existing paid orders show up in the new instant system
INSERT IGNORE INTO writer_wallet (writer_id, order_id, book_id, amount, commission_rate, status, available_at)
SELECT b.writer_id, o.id, oi.book_id,
  ROUND(oi.price * oi.quantity * (COALESCE(wa.commission_rate, 20) / 100), 2) as writer_earning,
  ROUND(100 - COALESCE(wa.commission_rate, 20), 2) as admin_rate,
  'Available',
  NOW()
FROM order_items oi
JOIN books b ON oi.book_id = b.id
JOIN orders o ON oi.order_id = o.id
LEFT JOIN writer_applications wa ON b.writer_id = wa.id
LEFT JOIN writer_wallet ww ON ww.order_id = o.id AND ww.book_id = oi.book_id
WHERE o.payment_status = 'completed'
  AND b.writer_id IS NOT NULL
  AND ww.id IS NULL;