<?php
/**
 * AJAX API: Get Order Status
 * Input: order_id (GET)
 * Output: JSON with status, payment_method, payment_status, tracking fields
 */
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');
include(__DIR__ . '/db.php');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$order_id = intval($_GET['order_id'] ?? 0);
if (!$order_id) {
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}

$stmt = $conn->prepare("SELECT id, status, order_status, payment_method, payment_status, latitude, longitude, total_amount, tracking_stage, shipped_date, delivered_date, last_updated_time FROM orders WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    echo json_encode(['error' => 'Order not found']);
    exit;
}

echo json_encode([
    'success'          => true,
    'order_id'         => $order['id'],
    'status'           => $order['status'],
    'order_status'     => $order['order_status'] ?? 'PENDING',
    'payment_method'   => $order['payment_method'],
    'payment_status'   => $order['payment_status'],
    'latitude'         => floatval($order['latitude']),
    'longitude'        => floatval($order['longitude']),
    'total_amount'     => floatval($order['total_amount']),
    'tracking_stage'   => intval($order['tracking_stage'] ?? 0),
    'shipped_date'     => $order['shipped_date'],
    'delivered_date'   => $order['delivered_date'],
    'last_updated_time'=> $order['last_updated_time']
]);
