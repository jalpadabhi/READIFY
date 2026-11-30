<?php
session_start();
include("../includes/db.php");
include_once("../includes/email_helper.php");
include_once("../includes/check_wallet_availability.php");

if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'upi';
    $upi_id = trim($_POST['upi_id'] ?? '');
    $bank_name = trim($_POST['bank_name'] ?? '');
    $bank_account = trim($_POST['bank_account'] ?? '');
    $bank_ifsc = trim($_POST['bank_ifsc'] ?? '');

    // Auto-check availability first
    checkAndUpdateWalletAvailability($conn, $writer_id);

    // Validate amount
    if ($amount <= 0) {
        $_SESSION['withdraw_error'] = 'Amount must be greater than 0';
        header("Location: dashboard.php?tab=withdrawals");
        exit;
    }

    // Get available balance
    $avail = 0;
    $aq = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM writer_wallet WHERE writer_id=? AND status='Available'");
    $aq->bind_param("i", $writer_id); $aq->execute(); $aq->bind_result($avail); $aq->fetch(); $aq->close();

    if ($amount > $avail) {
        $_SESSION['withdraw_error'] = 'Amount exceeds available balance of ₹' . number_format($avail, 0);
        header("Location: dashboard.php?tab=withdrawals");
        exit;
    }

    // Validate payment details
    if ($payment_method === 'upi' && empty($upi_id)) {
        $_SESSION['withdraw_error'] = 'Please enter a valid UPI ID';
        header("Location: dashboard.php?tab=withdrawals");
        exit;
    }
    if ($payment_method === 'bank' && (empty($bank_name) || empty($bank_account))) {
        $_SESSION['withdraw_error'] = 'Please fill in bank details';
        header("Location: dashboard.php?tab=withdrawals");
        exit;
    }

    // Prevent double withdrawal (check for pending same-amount request in last 5 minutes)
    $dupCheck = $conn->prepare("SELECT id FROM withdraw_requests WHERE writer_id=? AND amount=? AND status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $dupCheck->bind_param("id", $writer_id, $amount);
    $dupCheck->execute();
    if ($dupCheck->get_result()->num_rows > 0) {
        $dupCheck->close();
        $_SESSION['withdraw_error'] = 'A similar withdrawal request was submitted recently. Please wait.';
        header("Location: dashboard.php?tab=withdrawals");
        exit;
    }
    $dupCheck->close();

    // Insert withdrawal request
    $ins = $conn->prepare("INSERT INTO withdraw_requests (writer_id, amount, payment_method, upi_id, bank_name, bank_account, bank_ifsc) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ins->bind_param("idsssss", $writer_id, $amount, $payment_method, $upi_id, $bank_name, $bank_account, $bank_ifsc);
    $ins->execute();
    $ins->close();

    // Track writer request
    $reqStmt = $conn->prepare("INSERT INTO writer_requests (writer_id, book_id, request_type, status) VALUES (?, NULL, 'withdraw', 'pending')");
    $reqStmt->bind_param("i", $writer_id);
    @$reqStmt->execute();
    @$reqStmt->close();

    // Mark wallet entries as Withdrawn (up to the requested amount)
    $remaining = $amount;
    $walletEntries = $conn->query("SELECT id, amount FROM writer_wallet WHERE writer_id=$writer_id AND status='Available' ORDER BY created_at ASC");
    while ($entry = $walletEntries->fetch_assoc()) {
        if ($remaining <= 0) break;
        $conn->query("UPDATE writer_wallet SET status='Withdrawn' WHERE id=" . $entry['id']);
        $remaining -= $entry['amount'];
    }

    // Get writer name for notification
    $wn = $_SESSION['writer_name'] ?? 'Writer';

    // Admin notification
    addNotification($conn, null, null, 'warning', '💰 New Withdrawal Request',
        $wn . ' requested a withdrawal of ₹' . number_format($amount, 0) . ' via ' . strtoupper($payment_method) . '. Please review.');

    // Writer notification
    addNotification($conn, null, $writer_id, 'info', '📤 Withdrawal Request Submitted',
        'Your withdrawal request for ₹' . number_format($amount, 0) . ' has been submitted and is pending admin approval.');
}

header("Location: dashboard.php?tab=withdrawals");
exit;
