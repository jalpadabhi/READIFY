<?php
/**
 * Centralized Book Access Check API
 * Returns: { allowed, reason, plan, books_used, books_limit }
 * Reasons: purchased, subscription, preview_only, limit_reached, price_exceeded, premium_only
 * 
 * EARNING LOGIC (subscription reads):
 * per_book_value = plan_price / max_books
 * writer_income  = per_book_value × 0.65
 * platform_income = per_book_value × 0.35
 */
session_start();
include("db.php");
include_once("email_helper.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['allowed' => false, 'reason' => 'not_logged_in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$book_id = intval($_POST['book_id'] ?? $_GET['book_id'] ?? 0);
$action = $_POST['action'] ?? 'check';

if(!$book_id) {
    echo json_encode(['allowed' => false, 'reason' => 'invalid_book']);
    exit;
}

// Get book info
$bStmt = $conn->prepare("SELECT price, pdf_file, writer_id FROM books WHERE id=?");
$bStmt->bind_param("i", $book_id);
$bStmt->execute();
$bStmt->bind_result($bookPrice, $pdfFile, $bookWriterId);
$bStmt->fetch();
$bStmt->close();

if(!$pdfFile) {
    echo json_encode(['allowed' => false, 'reason' => 'no_pdf']);
    exit;
}

// 1. Check PURCHASE (always full access)
$pq = $conn->prepare("SELECT oi.id FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id=? AND oi.book_id=? AND (o.payment_status='completed' OR o.payment_method='cod') LIMIT 1");
$pq->bind_param("ii", $user_id, $book_id);
$pq->execute();
$pq->store_result();
$hasPurchased = $pq->num_rows > 0;
$pq->close();

if($hasPurchased) {
    echo json_encode(['allowed' => true, 'reason' => 'purchased']);
    exit;
}

// 2. Check SUBSCRIPTION
$sq = $conn->prepare("SELECT id, plan_name, price, books_used, books_limit, price_limit FROM subscriptions WHERE user_id=? AND status='active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
$sq->bind_param("i", $user_id);
$sq->execute();
$sub = $sq->get_result()->fetch_assoc();
$sq->close();

if(!$sub) {
    echo json_encode(['allowed' => false, 'reason' => 'preview_only', 'message' => 'No active subscription']);
    exit;
}

$subId = $sub['id'];
$planName = $sub['plan_name'];
$planPrice = floatval($sub['price']);
$booksUsed = intval($sub['books_used']);
$booksLimit = intval($sub['books_limit']);
$priceLimit = floatval($sub['price_limit']);

// 2a. Check if book already accessed via THIS subscription (no re-count)
$abStmt = $conn->prepare("SELECT id FROM subscription_books WHERE subscription_id=? AND book_id=?");
$abStmt->bind_param("ii", $subId, $book_id);
$abStmt->execute();
$abStmt->store_result();
$alreadyAccessed = $abStmt->num_rows > 0;
$abStmt->close();

if($alreadyAccessed) {
    echo json_encode(['allowed' => true, 'reason' => 'subscription', 'plan' => $planName, 'books_used' => $booksUsed, 'books_limit' => $booksLimit, 'already_accessed' => true]);
    exit;
}

// 2b. Check book price limit
if($bookPrice > $priceLimit) {
    // Premium book check
    if($bookPrice > 900) {
        echo json_encode(['allowed' => false, 'reason' => 'premium_only', 'plan' => $planName, 'book_price' => $bookPrice, 'price_limit' => $priceLimit, 
            'message' => 'This is a premium book. Upgrade to Premium Plan to unlock.']);
    } else {
        echo json_encode(['allowed' => false, 'reason' => 'price_exceeded', 'plan' => $planName, 'book_price' => $bookPrice, 'price_limit' => $priceLimit,
            'message' => 'This book is part of Premium collection. Upgrade your plan to access.']);
    }
    exit;
}

// 2c. Check books_used limit
if($booksUsed >= $booksLimit) {
    echo json_encode(['allowed' => false, 'reason' => 'limit_reached', 'plan' => $planName, 'books_used' => $booksUsed, 'books_limit' => $booksLimit,
        'message' => 'Your plan limit reached. Upgrade to continue reading premium books.']);
    exit;
}

// 2d. If action=access → actually record the access and increment
if($action === 'access') {
    // Insert into subscription_books
    $insStmt = $conn->prepare("INSERT IGNORE INTO subscription_books (user_id, subscription_id, book_id) VALUES (?, ?, ?)");
    $insStmt->bind_param("iii", $user_id, $subId, $book_id);
    $insStmt->execute();
    
    if($insStmt->affected_rows > 0) {
        // Increment books_used
        $conn->query("UPDATE subscriptions SET books_used = books_used + 1 WHERE id = $subId");
        $booksUsed++;
        
        // ====== SUBSCRIPTION EARNING SYSTEM ======
        // Track in reading_history (first-time read)
        $rhStmt = $conn->prepare("INSERT IGNORE INTO reading_history (user_id, book_id, counted, read_date) VALUES (?, ?, 1, NOW())");
        $rhStmt->bind_param("ii", $user_id, $book_id);
        $rhStmt->execute();
        $rhStmt->close();
        
        // Calculate and distribute earnings (only if book has a writer)
        if(!empty($bookWriterId) && $booksLimit > 0) {
            // FIXED FORMULA: per_book_value = plan_price / max_books
            $perBookValue = $planPrice / $booksLimit;
            $writerIncome = round($perBookValue * 0.65, 2);
            $platformIncome = round($perBookValue * 0.35, 2);
            
            // Check no duplicate earning for this user+book+subscription
            $dupCheck = $conn->prepare("SELECT id FROM writer_earnings WHERE user_id=? AND book_id=? AND subscription_id=?");
            $dupCheck->bind_param("iii", $user_id, $book_id, $subId);
            $dupCheck->execute();
            $dupCheck->store_result();
            $hasDuplicate = $dupCheck->num_rows > 0;
            $dupCheck->close();
            
            if(!$hasDuplicate) {
                // Insert writer earning record
                $weStmt = $conn->prepare("INSERT INTO writer_earnings (writer_id, book_id, user_id, subscription_id, plan_price, max_books, per_book_value, earning_amount, platform_share, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $weStmt->bind_param("iiiiddddd", $bookWriterId, $book_id, $user_id, $subId, $planPrice, $booksLimit, $perBookValue, $writerIncome, $platformIncome);
                $weStmt->execute();
                $weStmt->close();
                
                // Get book title for notification
                $bookTitleQ = $conn->prepare("SELECT title FROM books WHERE id=?");
                $bookTitleQ->bind_param("i", $book_id);
                $bookTitleQ->execute();
                $bookTitleQ->bind_result($bookTitleVal);
                $bookTitleQ->fetch();
                $bookTitleQ->close();
                
                // Notify writer about the earning
                addNotification($conn, null, $bookWriterId, 'success', 
                    '💰 Subscription Earning!',
                    'You earned ₹' . number_format($writerIncome, 2) . ' from a subscription read of "' . ($bookTitleVal ?? 'Unknown') . '". (Plan: ' . ucfirst($planName) . ' ₹' . number_format($planPrice, 0) . ')');
            }
        }
        // ====== END EARNING SYSTEM ======
    }
    $insStmt->close();
    
    // Add to user_library
    $libStmt = $conn->prepare("INSERT INTO user_library (user_id, book_id, is_subscription, subscription_id, last_opened) VALUES (?, ?, 1, ?, NOW()) ON DUPLICATE KEY UPDATE is_subscription=1, subscription_id=?, last_opened=NOW()");
    $libStmt->bind_param("iiii", $user_id, $book_id, $subId, $subId);
    $libStmt->execute();
    $libStmt->close();
}

echo json_encode(['allowed' => true, 'reason' => 'subscription', 'plan' => $planName, 'books_used' => $booksUsed, 'books_limit' => $booksLimit]);
?>
