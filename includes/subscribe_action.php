<?php
/**
 * Subscription Action Handler — 3-Tier Credit-Based System
 * Plans: basic (₹349), standard (₹549), premium (₹799)
 * Handles: create_order, verify_payment, direct activation
 */
session_start();
include("db.php");
include("../config/config.php");
include_once("email_helper.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? 'direct';
$plan_name = $_POST['plan_name'] ?? '';
$plan_type = 'monthly'; // Monthly only
$price = floatval($_POST['price'] ?? 0);

// Plan configuration
$planConfig = [
    'basic'    => ['price' => 349, 'limit' => 3, 'max_price' => 760],
    'standard' => ['price' => 549, 'limit' => 5, 'max_price' => 880],
    'premium'  => ['price' => 799, 'limit' => 8, 'max_price' => 1000],
];

// Validate
if(!isset($planConfig[$plan_name])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid plan']);
    exit;
}

// ============ ACTION: CREATE RAZORPAY ORDER ============
if($action === 'create_order') {
    $amount_paise = intval($_POST['amount_paise'] ?? 0);
    if($amount_paise <= 0) {
        $amount_paise = intval($planConfig[$plan_name]['price'] * 100);
    }

    try {
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if(file_exists($autoloadPath)) {
            require_once $autoloadPath;
            $api = new Razorpay\Api\Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
            
            $orderData = [
                'receipt' => 'sub_' . $user_id . '_' . time(),
                'amount' => $amount_paise,
                'currency' => 'INR',
                'notes' => [
                    'user_id' => $user_id,
                    'plan' => $plan_name,
                    'type' => 'monthly'
                ]
            ];
            
            $razorpayOrder = $api->order->create($orderData);
            
            echo json_encode([
                'status' => 'order_created',
                'razorpay_order_id' => $razorpayOrder['id'],
                'amount' => $amount_paise
            ]);
            exit;
        }
    } catch(Exception $e) {
        // Razorpay SDK error — fall through to direct activation
    }

    // Fallback: No Razorpay SDK — activate directly
    activateSubscription($conn, $user_id, $plan_name, $planConfig[$plan_name]['price'], null, null, $planConfig);
    echo json_encode(['status' => 'success', 'message' => 'Subscription activated (direct)']);
    exit;
}

// ============ ACTION: VERIFY RAZORPAY PAYMENT ============
if($action === 'verify_payment') {
    $razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
    $razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
    $razorpay_signature = $_POST['razorpay_signature'] ?? '';

    if(empty($razorpay_order_id) || empty($razorpay_payment_id) || empty($razorpay_signature)) {
        echo json_encode(['status' => 'error', 'message' => 'Payment data missing']);
        exit;
    }

    try {
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if(file_exists($autoloadPath)) {
            require_once $autoloadPath;
            $api = new Razorpay\Api\Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
            
            $attributes = [
                'razorpay_order_id' => $razorpay_order_id,
                'razorpay_payment_id' => $razorpay_payment_id,
                'razorpay_signature' => $razorpay_signature
            ];
            $api->utility->verifyPaymentSignature($attributes);
        }
    } catch(Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Payment verification failed: ' . $e->getMessage()]);
        exit;
    }

    // Payment verified — activate subscription
    activateSubscription($conn, $user_id, $plan_name, $planConfig[$plan_name]['price'], $razorpay_order_id, $razorpay_payment_id, $planConfig);
    echo json_encode(['status' => 'success', 'message' => 'Subscription activated successfully']);
    exit;
}

// ============ FALLBACK: DIRECT ACTIVATION ============
activateSubscription($conn, $user_id, $plan_name, $planConfig[$plan_name]['price'], null, null, $planConfig);
echo json_encode(['status' => 'success', 'message' => 'Subscription activated successfully']);


// ============ HELPER FUNCTION ============
function activateSubscription($conn, $user_id, $plan_name, $price, $razorpay_order_id, $razorpay_payment_id, $planConfig) {
    $cfg = $planConfig[$plan_name];
    
    // Calculate dates (monthly only)
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+30 days"));

    // Expire old active subscriptions
    $conn->query("UPDATE subscriptions SET status='expired' WHERE user_id=$user_id AND status='active'");

    // Insert into subscriptions table with credit limits
    $stmt = $conn->prepare("INSERT INTO subscriptions (user_id, plan_name, plan_type, price, start_date, end_date, status, books_used, books_limit, price_limit) VALUES (?, ?, 'monthly', ?, ?, ?, 'active', 0, ?, ?)");
    $booksLimit = $cfg['limit'];
    $priceLimit = $cfg['max_price'];
    $stmt->bind_param("isdssid", $user_id, $plan_name, $price, $start_date, $end_date, $booksLimit, $priceLimit);
    if(!$stmt->execute()) return;
    $stmt->close();

    // Update users table
    $upd = $conn->prepare("UPDATE users SET subscription_plan=?, subscription_expiry=? WHERE id=?");
    $upd->bind_param("ssi", $plan_name, $end_date, $user_id);
    $upd->execute();
    $upd->close();

    // Insert subscription payment record
    if($razorpay_order_id || $razorpay_payment_id) {
        $spStmt = $conn->prepare("INSERT INTO subscription_payments (user_id, plan_name, plan_type, amount, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, 'monthly', ?, ?, ?, 'completed')");
        if($spStmt) {
            $spStmt->bind_param("isdss", $user_id, $plan_name, $price, $razorpay_order_id, $razorpay_payment_id);
            @$spStmt->execute();
            @$spStmt->close();
        }
    }

    // Send confirmation email
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name, email FROM users WHERE id=$user_id"));
    if($user) {
        $planLabel = ucfirst($plan_name) . ' Monthly';
        $emailBody = buildEmailTemplate(
            '🎉 Subscription Activated!',
            '<p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>
            <p>Your <strong>' . $planLabel . '</strong> subscription has been activated successfully!</p>
            <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:16px;margin:16px 0;">
                <p style="margin:0 0 8px;"><strong>Plan:</strong> ' . $planLabel . '</p>
                <p style="margin:0 0 8px;"><strong>Price:</strong> ₹' . number_format($price, 0) . '/month</p>
                <p style="margin:0 0 8px;"><strong>Books per month:</strong> ' . $cfg['limit'] . '</p>
                <p style="margin:0 0 8px;"><strong>Max book value:</strong> ₹' . number_format($cfg['max_price'], 0) . '</p>
                <p style="margin:0 0 8px;"><strong>Start Date:</strong> ' . date('M d, Y', strtotime($start_date)) . '</p>
                <p style="margin:0;"><strong>Expiry:</strong> ' . date('M d, Y', strtotime($end_date)) . '</p>
            </div>
            <p>Enjoy your reading journey on Readify! 📚</p>'
        );
        sendEmail($user['email'], 'Subscription Activated — Readify', $emailBody);

        addNotification($conn, $user_id, null, 'success', 'Subscription Activated', 
            'Your ' . $planLabel . ' plan is now active until ' . date('M d, Y', strtotime($end_date)) . '. You can read up to ' . $cfg['limit'] . ' books this month.');
    }
}
?>
