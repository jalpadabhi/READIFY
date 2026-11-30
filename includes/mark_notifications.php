<?php
session_start();
include_once(__DIR__ . "/db.php");
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

$uid = $_SESSION['user_id'] ?? null;
$wid = $_SESSION['writer_id'] ?? null;
$isAdmin = isset($_SESSION['admin']);

if (!$uid && !$wid && !$isAdmin) {
    echo json_encode(['status' => 'error']);
    exit;
}

// Mark notifications as read based on role
if ($uid) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid AND is_read=0");
}
if ($wid) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE writer_id=$wid AND is_read=0");
}
if ($isAdmin) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id IS NULL AND writer_id IS NULL AND is_read=0");
}

echo json_encode(['status' => 'ok']);
