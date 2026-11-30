<?php
// AJAX Wishlist Handler
session_start();
include_once(__DIR__ . "/db.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login_required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$book_id = intval($_POST['book_id'] ?? 0);

if ($book_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid book']);
    exit;
}

// Check if already in wishlist
$check = $conn->prepare("SELECT id FROM wishlist WHERE user_id=? AND book_id=?");
$check->bind_param("ii", $user_id, $book_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // Remove from wishlist
    $check->close();
    $del = $conn->prepare("DELETE FROM wishlist WHERE user_id=? AND book_id=?");
    $del->bind_param("ii", $user_id, $book_id);
    $del->execute();
    $del->close();
    $action = 'removed';
} else {
    // Add to wishlist
    $check->close();
    $ins = $conn->prepare("INSERT INTO wishlist (user_id, book_id) VALUES (?,?)");
    $ins->bind_param("ii", $user_id, $book_id);
    $ins->execute();
    $ins->close();
    $action = 'added';
}

// Get updated count
$cnt = $conn->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?");
$cnt->bind_param("i", $user_id);
$cnt->execute();
$cnt->bind_result($count);
$cnt->fetch();
$cnt->close();

echo json_encode(['status' => 'ok', 'action' => $action, 'count' => $count]);
