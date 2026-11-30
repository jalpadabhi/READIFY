-- ============================================================
-- Readify: Reader System + Release Date Migration
-- ============================================================

-- 1. Reading Progress Table (resume reading feature)
CREATE TABLE IF NOT EXISTS reading_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    last_page INT NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_book (user_id, book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Ensure release_date column exists in book_info
ALTER TABLE book_info ADD COLUMN IF NOT EXISTS release_date DATE DEFAULT NULL;
