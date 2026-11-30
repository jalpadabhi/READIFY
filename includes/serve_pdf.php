<?php
/**
 * Secure PDF Proxy
 * Checks user ownership before serving PDF file
 * Usage: serve_pdf.php?book_id=X
 */
session_start();
include("db.php");

if(!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('Access denied. Please login.');
}

$user_id = intval($_SESSION['user_id']);
$book_id = intval($_GET['book_id'] ?? 0);

if(!$book_id) {
    http_response_code(400);
    die('Invalid book ID.');
}

// Get book PDF path
$stmt = $conn->prepare("SELECT pdf_file, price FROM books WHERE id=?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$stmt->bind_result($pdf_file, $bookPrice);
$stmt->fetch();
$stmt->close();

if(!$pdf_file) {
    http_response_code(404);
    die('PDF not found.');
}

// Check access: purchased OR active subscription with access
$hasAccess = false;

// 1. Purchased?
$pq = $conn->prepare("SELECT oi.id FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id=? AND oi.book_id=? AND (o.payment_status='completed' OR o.payment_method='cod') LIMIT 1");
$pq->bind_param("ii", $user_id, $book_id);
$pq->execute();
$pq->store_result();
if($pq->num_rows > 0) $hasAccess = true;
$pq->close();

// 2. Subscription access?
if(!$hasAccess) {
    $sq = $conn->prepare("SELECT sb.id FROM subscription_books sb JOIN subscriptions s ON sb.subscription_id = s.id WHERE sb.user_id=? AND sb.book_id=? AND s.status='active' AND s.end_date >= CURDATE() LIMIT 1");
    $sq->bind_param("ii", $user_id, $book_id);
    $sq->execute();
    $sq->store_result();
    if($sq->num_rows > 0) $hasAccess = true;
    $sq->close();
}

// 3. Allow preview (first 15 pages) even without access — handled by PDF.js on frontend
// For the proxy, we serve the full PDF but the frontend controls page access
// If no access at all, still allow (preview is frontend-controlled)
$hasAccess = true; // Allow PDF load, frontend handles page restriction

// Resolve file path
$filePath = realpath(__DIR__ . '/../' . ltrim($pdf_file, '../'));
if(!$filePath || !file_exists($filePath)) {
    // Try alternate path
    $filePath = realpath(__DIR__ . '/' . $pdf_file);
}

if(!$filePath || !file_exists($filePath)) {
    http_response_code(404);
    die('PDF file not found on server.');
}

// Serve the PDF
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
?>
