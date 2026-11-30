<?php
// AJAX Subscribe Endpoint — supports type-based subscriptions
session_start();
include_once(__DIR__ . "/db.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login_required', 'message' => 'Please login to subscribe.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? 'subscribe';
$type = $_POST['type'] ?? 'all'; // 'all', 'book', 'writer'

// Validate type
if (!in_array($type, ['all', 'book', 'writer'])) {
    $type = 'all';
}

// Get user email
$uq = $conn->prepare("SELECT email FROM users WHERE id = ?");
$uq->bind_param("i", $user_id);
$uq->execute();
$ur = $uq->get_result();
$user = $ur->fetch_assoc();
$uq->close();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    exit;
}

$email = $user['email'];

if ($action === 'unsubscribe') {
    $stmt = $conn->prepare("DELETE FROM subscribers WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['status' => 'ok', 'action' => 'unsubscribed', 'message' => 'You have been unsubscribed.']);
    exit;
}

// Subscribe — check if type column exists
$hasTypeCol = false;
$colCheck = $conn->query("SHOW COLUMNS FROM subscribers LIKE 'type'");
if ($colCheck && $colCheck->num_rows > 0) {
    $hasTypeCol = true;
}

// If no type column, add it
if (!$hasTypeCol) {
    $conn->query("ALTER TABLE subscribers ADD COLUMN type VARCHAR(20) DEFAULT 'all' AFTER email");
    $hasTypeCol = true;
}

// Check if already subscribed
$chk = $conn->prepare("SELECT id FROM subscribers WHERE user_id = ? AND type = ?");
$chk->bind_param("is", $user_id, $type);
$chk->execute();
$exists = $chk->get_result()->num_rows > 0;
$chk->close();

if ($exists) {
    echo json_encode(['status' => 'ok', 'action' => 'already', 'message' => 'You are already subscribed!']);
    exit;
}

// Insert subscription
$stmt = $conn->prepare("INSERT INTO subscribers (user_id, email, type) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $email, $type);
$stmt->execute();
$stmt->close();

// If subscribing to 'all', also remove individual type subscriptions to avoid duplicates
if ($type === 'all') {
    $conn->query("DELETE FROM subscribers WHERE user_id = $user_id AND type != 'all'");
}

echo json_encode(['status' => 'ok', 'action' => 'subscribed', 'message' => 'Successfully subscribed! You will receive notifications for new books and writer updates. 🔔']);

