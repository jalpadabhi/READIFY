<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
include("../includes/db.php");
include("../config/config.php");
include_once("../includes/email_helper.php");

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

if (!isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$fullname = trim($_POST['fullname']);
$address = trim($_POST['address']);
$city = trim($_POST['city']);
$pincode = trim($_POST['pincode']);
$mobile = trim($_POST['mobile']);
$payment_method = $_POST['payment_method'];

$payment_status = "Pending";
$razorpay_order_id = null;
$razorpay_payment_id = null;

// ====== RAZORPAY VERIFICATION ======
if ($payment_method !== 'cod') {
    if (!isset($_POST['razorpay_order_id']) || !isset($_POST['razorpay_payment_id']) || !isset($_POST['razorpay_signature'])) {
        die("Payment data missing!");
    }
    $razorpay_order_id = $_POST['razorpay_order_id'];
    $razorpay_payment_id = $_POST['razorpay_payment_id'];
    $razorpay_signature = $_POST['razorpay_signature'];

    try {
        $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
        $attributes = [
            'razorpay_order_id' => $razorpay_order_id,
            'razorpay_payment_id' => $razorpay_payment_id,
            'razorpay_signature' => $razorpay_signature
        ];
        $api->utility->verifyPaymentSignature($attributes);
        $payment_status = "completed";
    } catch (Exception $e) {
        $payment_status = "Failed";
    }
} else {
    $payment_status = "pending";
}

// ====== 1. Insert customer ======
$stmt = $conn->prepare("INSERT INTO customers (user_id, fullname, address, city, pincode, mobile) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssss", $user_id, $fullname, $address, $city, $pincode, $mobile);
$stmt->execute();
$customer_id = $conn->insert_id;
$stmt->close();

// ====== 2. Get items: Direct book OR cart ======
$total_amount = 0;
$cart_db_items = [];
$is_direct_purchase = false;
$direct_book_id = intval($_POST['direct_book_id'] ?? 0);

if ($direct_book_id > 0) {
    // Direct Buy Now — single book purchase
    $bq = $conn->prepare("SELECT id as book_id, price, title, writer_id FROM books WHERE id=?");
    $bq->bind_param("i", $direct_book_id);
    $bq->execute();
    $br = $bq->get_result();
    if ($brow = $br->fetch_assoc()) {
        $brow['quantity'] = 1;
        $cart_db_items[] = $brow;
        $total_amount = $brow['price'];
        $is_direct_purchase = true;
    }
    $bq->close();
}

if (empty($cart_db_items)) {
    // Fallback to cart DB
    $cq = $conn->prepare("SELECT c.book_id, c.quantity, b.price, b.title, b.writer_id FROM cart c JOIN books b ON c.book_id = b.id WHERE c.user_id=?");
    $cq->bind_param("i", $user_id);
    $cq->execute();
    $cr = $cq->get_result();
    while ($row = $cr->fetch_assoc()) {
        $cart_db_items[] = $row;
        $total_amount += $row['price'] * $row['quantity'];
    }
    $cq->close();
}

if (empty($cart_db_items)) {
    die("Cart is empty. Cannot place order.");
}

// ====== 3. Insert order ======
// order_status = PENDING (tracking starts only when admin ships)
// payment_status = completed (UPI) or pending (COD)
$order_status_val = 'PENDING';
$legacy_status = 'pending';
$stmt = $conn->prepare("INSERT INTO orders (user_id, customer_id, total_amount, status, payment_method, payment_status, order_status, tracking_stage) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
$stmt->bind_param("iidssss", $user_id, $customer_id, $total_amount, $legacy_status, $payment_method, $payment_status, $order_status_val);
$stmt->execute();
$order_id = $conn->insert_id;
$stmt->close();

// ====== 4. Insert payment ======
$stmt = $conn->prepare("INSERT INTO payments (user_id, order_id, razorpay_order_id, razorpay_payment_id, amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iissdss", $user_id, $order_id, $razorpay_order_id, $razorpay_payment_id, $total_amount, $payment_method, $payment_status);
$stmt->execute();
$stmt->close();

// ====== 5. Insert order items + Update purchase counts ======
foreach ($cart_db_items as $item) {
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiid", $order_id, $item['book_id'], $item['quantity'], $item['price']);
    $stmt->execute();
    $stmt->close();

    // Increment book purchase_count & decrement stock for sales tracking (#7, #17)
    $qty = intval($item['quantity']);
    $bid = intval($item['book_id']);
    $conn->query("UPDATE books SET purchase_count = purchase_count + $qty, stock = GREATEST(0, stock - $qty) WHERE id = $bid");

    // Update writer stats (#8) — total_books_sold and total_revenue
    if (!empty($item['writer_id'])) {
        $wid = intval($item['writer_id']);
        $itemRevenue = floatval($item['price']) * $qty;
        $conn->query("UPDATE writer_applications SET total_books_sold = total_books_sold + $qty, total_revenue = total_revenue + $itemRevenue WHERE id = $wid");
    }
}

// ====== 5b. Add purchased books to user_library (with is_purchased=1) ======
foreach ($cart_db_items as $item) {
    $bid = intval($item['book_id']);
    $conn->query("INSERT INTO user_library (user_id, book_id, is_purchased, last_opened) VALUES ($user_id, $bid, 1, NOW()) ON DUPLICATE KEY UPDATE is_purchased=1, last_opened=NOW()");
}

// ====== 5c. INSTANT writer wallet entry (on payment completed) ======
if ($payment_status === 'completed') {
    $holdingMinutes = 10;
    foreach ($cart_db_items as $item) {
        if (empty($item['writer_id'])) continue;
        $writerId = intval($item['writer_id']);
        $bookTotal = floatval($item['price']) * intval($item['quantity']);

        // Get writer's commission_rate (writer gets this %, admin gets rest)
        $writerCommRate = 20.00; // default writer commission
        $crStmt = $conn->prepare("SELECT commission_rate FROM writer_applications WHERE id=?");
        $crStmt->bind_param("i", $writerId); $crStmt->execute();
        $crStmt->bind_result($fetchedRate);
        if($crStmt->fetch() && $fetchedRate >= 0) $writerCommRate = $fetchedRate;
        $crStmt->close();

        // Writer earning = bookTotal * (writerCommRate / 100)
        $writerEarning = $bookTotal * ($writerCommRate / 100);

        // Check for duplicate wallet entry
        $existCheck = $conn->prepare("SELECT id FROM writer_wallet WHERE order_id=? AND book_id=?");
        $existCheck->bind_param("ii", $order_id, $item['book_id']);
        $existCheck->execute();
        if ($existCheck->get_result()->num_rows > 0) { $existCheck->close(); continue; }
        $existCheck->close();

        // Insert wallet entry with holding period
        $adminRate = 100 - $writerCommRate;
        $stmt = $conn->prepare("INSERT INTO writer_wallet (writer_id, order_id, book_id, amount, commission_rate, status, available_at)
            VALUES (?, ?, ?, ?, ?, 'Holding', DATE_ADD(NOW(), INTERVAL ? MINUTE))");
        $stmt->bind_param("iiiddi", $writerId, $order_id, $item['book_id'], $writerEarning, $adminRate, $holdingMinutes);
        $stmt->execute();
        $stmt->close();

        // Notify writer about earning
        addNotification($conn, null, $writerId, 'success', '💰 New Earning!',
            'You earned ₹' . number_format($writerEarning, 0) . ' from order #' . $order_id . ' for "' . $item['title'] . '". Amount will be available after holding period.');
    }
}

// ====== 6. Create notification ======
$notif_title = "Order Placed Successfully!";
$notif_msg = "Your order #$order_id for ₹" . number_format($total_amount, 0) . " has been placed. " . ($payment_method === 'cod' ? 'Payment via Cash on Delivery.' : 'Payment completed online.');
$notif_type = "success";
$stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $user_id, $notif_type, $notif_title, $notif_msg);
$stmt->execute();
$stmt->close();

// ====== 8. Clear DB cart (only if not a direct purchase) ======
if (!$is_direct_purchase) {
    $conn->query("DELETE FROM cart WHERE user_id=$user_id");
}
unset($_SESSION['cart']);

// ====== 9. Send emails ======
// Get user email
$ue = $conn->prepare("SELECT email, full_name FROM users WHERE id=?");
$ue->bind_param("i", $user_id);
$ue->execute();
$ue->bind_result($userEmail, $userName);
$ue->fetch();
$ue->close();

if ($userEmail) {
    // Order placed email
    $orderEmailBody = emailOrderPlaced($userName, $order_id, $total_amount, $payment_method, $cart_db_items);
    $emailStatus = sendEmail($userEmail, "Order Confirmed — #$order_id — Readify", $orderEmailBody) ? 'sent' : 'failed';
    logEmail($conn, $user_id, $userEmail, "Order Confirmed — #$order_id", $notif_msg, $emailStatus);

    // Payment email
    if ($payment_status === 'completed') {
        $payEmailBody = emailPaymentSuccess($userName, $order_id, $total_amount, $razorpay_payment_id);
        $payStatus = sendEmail($userEmail, "Payment Successful — Order #$order_id", $payEmailBody) ? 'sent' : 'failed';
        logEmail($conn, $user_id, $userEmail, "Payment Successful — Order #$order_id", "Payment of ₹" . number_format($total_amount, 0) . " processed successfully.", $payStatus);

        addNotification(
            $conn,
            $user_id,
            null,
            'success',
            '💳 Payment Successful',
            "Payment of ₹" . number_format($total_amount, 0) . " for order #$order_id was successful."
        );
    } elseif ($payment_status === 'Failed') {
        $failEmailBody = emailPaymentFailed($userName, $order_id, $total_amount);
        $failStatus = sendEmail($userEmail, "Payment Failed — Order #$order_id", $failEmailBody) ? 'sent' : 'failed';
        logEmail($conn, $user_id, $userEmail, "Payment Failed — Order #$order_id", "Payment failed for order #$order_id.", $failStatus);

        addNotification(
            $conn,
            $user_id,
            null,
            'warning',
            '❌ Payment Failed',
            "Payment for order #$order_id could not be processed. Please try again."
        );
    }
}

// ====== 10. Admin notification for new order ======
addNotification(
    $conn,
    null,
    null,
    'order',
    'New Order Received 🛒',
    $userName . " placed order #$order_id for ₹" . number_format($total_amount, 0) . "."
);

// ====== 11. Writer notifications for orders on their books ======
$writerNotified = [];
foreach ($cart_db_items as $item) {
    if (!empty($item['writer_id']) && !in_array($item['writer_id'], $writerNotified)) {
        addNotification(
            $conn,
            null,
            $item['writer_id'],
            'success',
            'New Order on Your Book! 🎉',
            'Someone purchased "' . $item['title'] . '". Check your dashboard for sales details.'
        );
        $writerNotified[] = $item['writer_id'];
    }
}

// ====== 9. Show simple success popup + redirect to library ======
include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmed — Readify</title>
    <style>
        .success-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(6px);
            animation: fadeIn 0.3s ease;
        }
        .success-popup {
            background: #fff;
            border-radius: 24px;
            padding: 48px 40px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: popIn 0.4s ease;
            box-shadow: 0 24px 64px rgba(0,0,0,0.15);
        }
        .success-popup .check-circle {
            width: 80px; height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #D1FAE5, #A7F3D0);
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 24px rgba(16,185,129,0.2);
        }
        .success-popup .check-circle i {
            font-size: 2rem;
            color: #059669;
            animation: checkBounce 0.6s ease 0.3s both;
        }
        .success-popup h2 {
            font-size: 1.3rem;
            color: #1E293B;
            margin-bottom: 8px;
            font-family: var(--font-sans);
        }
        .success-popup p {
            color: #64748B;
            font-size: 0.9rem;
            margin-bottom: 0;
            line-height: 1.5;
        }
        .success-popup .ok-btn {
            margin-top: 24px;
            padding: 14px 48px;
            background: linear-gradient(135deg, #2563EB, #7C3AED);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            font-family: var(--font-sans);
            transition: all 0.3s;
        }
        .success-popup .ok-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(37,99,235,0.4);
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes popIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        @keyframes checkBounce { 0% { transform: scale(0); } 50% { transform: scale(1.3); } 100% { transform: scale(1); } }
    </style>
</head>
<body>
    <div class="success-overlay">
        <div class="success-popup">
            <div class="check-circle"><i class="fas fa-check"></i></div>
            <h2>✅ Payment Successful!</h2>
            <p>Your order #<?= $order_id; ?> has been placed successfully.<br>Amount: ₹<?= number_format($total_amount, 0); ?></p>
            <button class="ok-btn" onclick="window.location.href='library.php';">OK</button>
        </div>
    </div>
    <?php include "../includes/footer.php"; ?>
</body>
</html>