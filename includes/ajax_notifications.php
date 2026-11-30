<?php
/**
 * AJAX Notifications Endpoint
 * Returns notification count + latest notifications as JSON
 * Supports user_id (customer panel) AND writer_id (writer panel) AND admin
 */
session_start();
include_once(__DIR__ . "/db.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

$uid = $_SESSION['user_id'] ?? null;
$wid = $_SESSION['writer_id'] ?? null;
$isAdmin = isset($_SESSION['admin']);

if (!$uid && !$wid && !$isAdmin) {
    echo json_encode(['count' => 0, 'notifications' => []]);
    exit;
}

// Build query based on role
$where = [];
$params = [];
$types = '';

if ($uid) {
    $where[] = 'user_id=?';
    $params[] = $uid;
    $types .= 'i';
}
if ($wid) {
    $where[] = 'writer_id=?';
    $params[] = $wid;
    $types .= 'i';
}
if ($isAdmin) {
    // Admin sees notifications where both user_id and writer_id are NULL (system-wide/admin notifications)
    $where[] = '(user_id IS NULL AND writer_id IS NULL)';
}

$whereClause = implode(' OR ', $where);

// Get unread count
$countSql = "SELECT COUNT(*) as c FROM notifications WHERE ($whereClause) AND is_read=0";
$countStmt = $conn->prepare($countSql);
if ($types) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$count = $countStmt->get_result()->fetch_assoc()['c'];
$countStmt->close();

// Get latest notifications
$notifications = [];
$nSql = "SELECT id, type, title, message, is_read, created_at FROM notifications WHERE ($whereClause) ORDER BY created_at DESC LIMIT 10";
$nStmt = $conn->prepare($nSql);
if ($types) $nStmt->bind_param($types, ...$params);
$nStmt->execute();
$result = $nStmt->get_result();
while ($n = $result->fetch_assoc()) {
    // Time ago
    $diff = time() - strtotime($n['created_at']);
    if ($diff < 60) $n['time_ago'] = 'Just now';
    elseif ($diff < 3600) $n['time_ago'] = floor($diff/60) . 'm ago';
    elseif ($diff < 86400) $n['time_ago'] = floor($diff/3600) . 'h ago';
    elseif ($diff < 172800) $n['time_ago'] = 'Yesterday';
    else $n['time_ago'] = date('M d, g:i A', strtotime($n['created_at']));

    $notifications[] = $n;
}
$nStmt->close();

echo json_encode([
    'count' => (int)$count,
    'notifications' => $notifications
]);
