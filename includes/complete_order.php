<?php
/**
 * AJAX API: Complete Order
 * Called when delivery is confirmed (auto or manual)
 * - Sets order_status to DELIVERED, tracking_stage to 4
 * - If COD: sets payment_status to 'completed'
 * - Triggers writer wallet calculation per book per writer
 * - Commission = Book Total × Admin Commission Rate (from writer_applications)
 * - Writer Earnings = Book Total - Commission
 */
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');
include(__DIR__ . '/db.php');
include_once(__DIR__ . '/email_helper.php');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$order_id = intval($_POST['order_id'] ?? 0);
if (!$order_id) {
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}

// Get order info
$stmt = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=? AND o.user_id=?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo json_encode(['error' => 'Order not found']);
    exit;
}

// Check if already delivered
$currentOrderStatus = $order['order_status'] ?? strtolower($order['status']);
if ($order['status'] === 'completed' || $currentOrderStatus === 'DELIVERED') {
    echo json_encode(['success' => true, 'message' => 'Already completed']);
    exit;
}

$now = date('Y-m-d H:i:s');

// 1. Update order status to completed/delivered
$conn->query("UPDATE orders SET status='completed', order_status='DELIVERED', tracking_stage=4, delivered_date='$now', last_updated_time='$now' WHERE id=$order_id");
$conn->query("UPDATE order_tracking SET status='delivered', current_location='Delivered' WHERE order_id=$order_id");

// 2. If COD, mark payment as completed
if (strtolower($order['payment_method'] ?? 'cod') === 'cod') {
    $conn->query("UPDATE orders SET payment_status='completed' WHERE id=$order_id");
    $conn->query("UPDATE payments SET status='completed' WHERE order_id=$order_id");
}

// 3. Send delivery notification + email
if ($order['email']) {
    $emailBody = emailOrderDelivered($order['full_name'], $order_id);
    sendAndLog($conn, $order['user_id'], null, $order['email'],
        "Order #$order_id Delivered — Readify", $emailBody,
        'success', '📦 Order Delivered!',
        "Your order #$order_id has been delivered successfully!");
}

// 4. Add purchased books to user_library
$libItems = $conn->query("SELECT oi.book_id FROM order_items oi WHERE oi.order_id = $order_id");
while ($libItem = $libItems->fetch_assoc()) {
    $libBid = $libItem['book_id'];
    $libUid = $order['user_id'];
    $conn->query("INSERT INTO user_library (user_id, book_id, is_purchased, last_opened) VALUES ($libUid, $libBid, 1, NOW()) ON DUPLICATE KEY UPDATE is_purchased=1");
}

// 5. Calculate writer earnings and insert into writer_wallet
$items = $conn->query("SELECT oi.*, b.writer_id, b.price as book_price, b.title
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    WHERE oi.order_id = $order_id");

$writerNotified = [];
$holdingMinutes = 10; // 10 minute holding period

while ($item = $items->fetch_assoc()) {
    if (empty($item['writer_id'])) continue;

    // Get per-writer commission rate (writer gets this %, admin gets rest)
    $writerCommRate = 20.00; // default writer commission
    $crStmt = $conn->prepare("SELECT commission_rate FROM writer_applications WHERE id=?");
    $crStmt->bind_param("i", $item['writer_id']); $crStmt->execute();
    $crStmt->bind_result($fetchedRate); 
    if($crStmt->fetch() && $fetchedRate >= 0) $writerCommRate = $fetchedRate;
    $crStmt->close();

    // Book total = price × quantity
    $bookTotal = $item['book_price'] * $item['quantity'];
    // Writer earnings = Book Total × Writer Commission Rate %
    $writerEarning = $bookTotal * ($writerCommRate / 100);
    // Admin keeps the rest
    $adminRate = 100 - $writerCommRate;
    $writerId = $item['writer_id'];

    // Check if wallet entry already exists for this order+book
    $existCheck = $conn->prepare("SELECT id FROM writer_wallet WHERE order_id=? AND book_id=?");
    $existCheck->bind_param("ii", $order_id, $item['book_id']);
    $existCheck->execute();
    if ($existCheck->get_result()->num_rows > 0) {
        $existCheck->close();
        continue; // Skip duplicate
    }
    $existCheck->close();

    // Insert wallet entry with holding period (commission_rate stores admin's rate)
    $stmt = $conn->prepare("INSERT INTO writer_wallet (writer_id, order_id, book_id, amount, commission_rate, status, available_at)
        VALUES (?, ?, ?, ?, ?, 'Holding', DATE_ADD(NOW(), INTERVAL ? MINUTE))");
    $stmt->bind_param("iiiddi", $writerId, $order_id, $item['book_id'], $writerEarning, $adminRate, $holdingMinutes);
    $stmt->execute();
    $stmt->close();

    // Notify writer (once per writer per order)
    if (!in_array($writerId, $writerNotified)) {
        addNotification($conn, null, $writerId, 'success', '💰 New Earning!',
            'You earned ₹' . number_format($writerEarning, 0) . ' from order #' . $order_id . ' for "' . $item['title'] . '". Amount will be available for withdrawal after holding period.');
        $writerNotified[] = $writerId;
    }
}

echo json_encode(['success' => true, 'message' => 'Order completed successfully']);
