<?php
/**
 * Readify Email & Notification Helper
 * Uses PHPMailer with SMTP. Loads credentials from .env
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Auto-load PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Parse .env file and return key-value pairs
 */
function loadEnv($path = null) {
    static $env = null;
    if ($env !== null) return $env;
    $env = [];
    // Try multiple locations
    $paths = [
        $path,
        __DIR__ . '/../.env',
        __DIR__ . '/.env',
    ];
    foreach ($paths as $p) {
        if ($p && file_exists($p)) {
            $lines = file($p, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || $line[0] === '#') continue;
                if (strpos($line, '=') === false) continue;
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, " \t\n\r\0\x0B\"'");
                $env[$key] = $value;
            }
        }
    }
    return $env;
}

/**
 * Send an email using PHPMailer SMTP
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $body HTML body content
 * @return bool True on success, false on failure
 */
function sendEmail($to, $subject, $body) {
    $env = loadEnv();
    $mail = new PHPMailer(true);

    try {
        // SMTP config
        $mail->isSMTP();
        $mail->Host       = $env['SMTP_HOST'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $env['SMTP_USER'] ?? '';
        $mail->Password   = $env['SMTP_PASS'] ?? ($env['SMTP_SECREATE_KEY'] ?? '');
        $mail->SMTPSecure = ($env['SMTP_SECURE'] ?? 'tls') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = intval($env['SMTP_PORT'] ?? 587);

        // Sender
        $mail->setFrom(
            $env['SMTP_FROM'] ?? $env['SMTP_USER'] ?? 'noreply@readify.com',
            $env['SMTP_FROM_NAME'] ?? 'Book Store'
        );

        // Recipient
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $body));

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Readify Email Error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Log email to database
 */
function logEmail($conn, $userId, $email, $subject, $message, $status = 'sent') {
    $stmt = $conn->prepare("INSERT INTO emails_log (user_id, email, subject, message, status) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issss", $userId, $email, $subject, $message, $status);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Add notification to database
 */
function addNotification($conn, $userId, $writerId, $type, $title, $message, $link = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, writer_id, type, title, message, link) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("iissss", $userId, $writerId, $type, $title, $message, $link);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Send email + log + notify in one call
 */
function sendAndLog($conn, $userId, $writerId, $email, $subject, $body, $notifType, $notifTitle, $notifMsg, $link = null) {
    // 1. Store notification
    addNotification($conn, $userId, $writerId, $notifType, $notifTitle, $notifMsg, $link);

    // 2. Send email
    $status = sendEmail($email, $subject, $body) ? 'sent' : 'failed';

    // 3. Log email
    $logUserId = $userId ?: $writerId;
    logEmail($conn, $logUserId, $email, $subject, $notifMsg, $status);

    return $status === 'sent';
}

/**
 * Notify all subscribers — called on admin events (book approved, writer approved, etc.)
 * @param string $subType Optional: 'book' or 'writer' to filter subscribers by type
 */
function notifySubscribers($conn, $type, $title, $message, $link = null, $subType = null) {
    // Try to query with type filter if subType is specified
    $query = "SELECT DISTINCT user_id FROM subscribers";
    if ($subType) {
        // Check if 'type' column exists in subscribers table
        $colCheck = $conn->query("SHOW COLUMNS FROM subscribers LIKE 'type'");
        if ($colCheck && $colCheck->num_rows > 0) {
            $query .= " WHERE type='$subType' OR type='all'";
        }
    }
    $subs = $conn->query($query);
    if (!$subs || $subs->num_rows === 0) return 0;
    $count = 0;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, writer_id, type, title, message, link) VALUES (?, NULL, ?, ?, ?, ?)");
    if (!$stmt) return 0;
    $inserted = []; // Prevent duplicate notifications to same user
    while ($sub = $subs->fetch_assoc()) {
        $uid = $sub['user_id'];
        if (isset($inserted[$uid])) continue;
        $inserted[$uid] = true;
        $stmt->bind_param("issss", $uid, $type, $title, $message, $link);
        $stmt->execute();
        $count++;
    }
    $stmt->close();
    return $count;
}

/**
 * Build styled HTML email template
 */
function buildEmailTemplate($heading, $messageBody, $ctaText = '', $ctaUrl = '') {
    $cta = '';
    if ($ctaText && $ctaUrl) {
        $cta = '<tr><td style="padding:24px 40px 0;">
            <a href="' . htmlspecialchars($ctaUrl) . '" style="display:inline-block;padding:12px 32px;background:linear-gradient(135deg,#2563EB,#4F46E5);color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:15px;">' . htmlspecialchars($ctaText) . '</a>
        </td></tr>';
    }

    return '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:0;background:#F1F5F9;font-family:\'Segoe UI\',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;padding:32px 0;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">
  <!-- Header -->
  <tr><td style="background:linear-gradient(135deg,#0F172A,#1E293B,#1E1B4B);padding:32px 40px;text-align:center;">
    <h1 style="margin:0;color:#F1F5F9;font-size:24px;font-weight:800;">📚 Read<span style="color:#818CF8;">ify</span></h1>
    <p style="margin:8px 0 0;color:#94A3B8;font-size:13px;">Your Book Marketplace</p>
  </td></tr>
  <!-- Heading -->
  <tr><td style="padding:32px 40px 8px;">
    <h2 style="margin:0;color:#1E293B;font-size:20px;font-weight:700;">' . $heading . '</h2>
  </td></tr>
  <!-- Body -->
  <tr><td style="padding:16px 40px;color:#475569;font-size:15px;line-height:1.7;">
    ' . $messageBody . '
  </td></tr>
  ' . $cta . '
  <!-- Footer -->
  <tr><td style="padding:32px 40px;border-top:1px solid #E2E8F0;margin-top:24px;">
    <p style="margin:0;color:#94A3B8;font-size:12px;text-align:center;">
      This email was sent by Readify Book Store.<br>
      © ' . date('Y') . ' Readify. All rights reserved.
    </p>
  </td></tr>
</table>
</td></tr></table>
</body></html>';
}

// ============== EMAIL TEMPLATE BUILDERS ==============

function emailWriterApproved($writerName) {
    return buildEmailTemplate(
        '🎉 Congratulations, ' . htmlspecialchars($writerName) . '!',
        '<p>Great news! Your writer application has been <strong style="color:#059669;">approved</strong> by our admin team.</p>
        <p>You can now log in to your Writer Dashboard to start publishing your books on Readify.</p>
        <p style="margin-top:16px;padding:16px;background:#F0FDF4;border-radius:8px;border-left:4px solid #059669;">
            <strong>What\'s next?</strong><br>
            ✅ Login to your Writer Dashboard<br>
            ✅ Add your first book<br>
            ✅ Start earning royalties!
        </p>',
        'Login to Dashboard', 'http://localhost/demo/writer/login.php'
    );
}

function emailWriterRejected($writerName) {
    return buildEmailTemplate(
        'Application Update',
        '<p>Dear ' . htmlspecialchars($writerName) . ',</p>
        <p>We regret to inform you that your writer application has been <strong style="color:#DC2626;">not approved</strong> at this time.</p>
        <p>This may be due to incomplete information or other criteria. You are welcome to apply again with updated details.</p>
        <p style="margin-top:16px;padding:16px;background:#FEF2F2;border-radius:8px;border-left:4px solid #DC2626;">
            If you have questions, please contact our support team.
        </p>'
    );
}

function emailBookApproved($writerName, $bookTitle) {
    return buildEmailTemplate(
        '📖 Book Approved!',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your book <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#059669;">approved</strong> and is now live on the Readify store!</p>
        <p>Readers can now discover, purchase, and enjoy your book.</p>',
        'View Dashboard', 'http://localhost/demo/writer/dashboard.php?tab=books'
    );
}

function emailBookRejected($writerName, $bookTitle) {
    return buildEmailTemplate(
        'Book Review Update',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your book <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#DC2626;">rejected</strong> by our review team.</p>
        <p>Please review your submission and make necessary changes before resubmitting.</p>'
    );
}

function emailBookUpdateApproved($writerName, $bookTitle) {
    return buildEmailTemplate(
        '✏️ Book Update Approved',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your update for <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#059669;">approved</strong>. The changes are now live.</p>'
    );
}

function emailBookUpdateRejected($writerName, $bookTitle) {
    return buildEmailTemplate(
        'Book Update Rejected',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your update request for <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#DC2626;">rejected</strong>. The original book data remains unchanged.</p>'
    );
}

function emailBookDeleteApproved($writerName, $bookTitle) {
    return buildEmailTemplate(
        '🗑️ Book Deletion Approved',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your request to delete <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#059669;">approved</strong>. The book has been removed from the store.</p>'
    );
}

function emailBookDeleteRejected($writerName, $bookTitle) {
    return buildEmailTemplate(
        'Book Deletion Rejected',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your request to delete <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been <strong style="color:#DC2626;">rejected</strong>. The book remains live on the store.</p>'
    );
}

function emailAdminDeletedBook($writerName, $bookTitle) {
    return buildEmailTemplate(
        '⚠️ Book Removed by Admin',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your book <strong>"' . htmlspecialchars($bookTitle) . '"</strong> has been removed from the Readify store by an administrator.</p>
        <p>If you believe this was done in error, please contact our support team.</p>'
    );
}

function emailOrderPlaced($userName, $orderId, $totalAmount, $paymentMethod, $items) {
    $itemsHtml = '';
    foreach ($items as $item) {
        $itemsHtml .= '<tr>
            <td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:14px;">' . htmlspecialchars($item['title']) . '</td>
            <td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:14px;text-align:center;">' . $item['quantity'] . '</td>
            <td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:14px;text-align:right;">₹' . number_format($item['price'] * $item['quantity'], 0) . '</td>
        </tr>';
    }

    return buildEmailTemplate(
        '🛒 Order Confirmed — #' . $orderId,
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Thank you for your order! Here are the details:</p>
        <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #E2E8F0;border-radius:8px;overflow:hidden;margin:16px 0;">
            <thead><tr style="background:#F8FAFC;">
                <th style="padding:10px 12px;text-align:left;font-size:12px;color:#64748B;text-transform:uppercase;">Book</th>
                <th style="padding:10px 12px;text-align:center;font-size:12px;color:#64748B;text-transform:uppercase;">Qty</th>
                <th style="padding:10px 12px;text-align:right;font-size:12px;color:#64748B;text-transform:uppercase;">Amount</th>
            </tr></thead>
            <tbody>' . $itemsHtml . '</tbody>
            <tfoot><tr style="background:#F0F9FF;">
                <td colspan="2" style="padding:12px;font-weight:700;font-size:15px;">Total</td>
                <td style="padding:12px;font-weight:700;font-size:15px;text-align:right;color:#2563EB;">₹' . number_format($totalAmount, 0) . '</td>
            </tr></tfoot>
        </table>
        <p><strong>Payment:</strong> ' . ($paymentMethod === 'cod' ? 'Cash on Delivery' : 'Paid Online') . '</p>',
        'View Your Orders', 'http://localhost/demo/pages/profile.php?tab=orders'
    );
}

function emailPaymentSuccess($userName, $orderId, $amount, $transactionId) {
    return buildEmailTemplate(
        '💳 Payment Successful',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Your payment has been successfully processed!</p>
        <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:16px;margin:16px 0;">
            <p style="margin:0 0 8px;"><strong>Order ID:</strong> #' . $orderId . '</p>
            <p style="margin:0 0 8px;"><strong>Amount:</strong> ₹' . number_format($amount, 0) . '</p>
            <p style="margin:0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transactionId ?? 'N/A') . '</p>
        </div>'
    );
}

function emailPaymentFailed($userName, $orderId, $amount) {
    return buildEmailTemplate(
        '❌ Payment Failed',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Unfortunately, your payment for Order #' . $orderId . ' (₹' . number_format($amount, 0) . ') could not be processed.</p>
        <p>Please try again or use a different payment method.</p>'
    );
}

function emailOrderShipped($userName, $orderId) {
    return buildEmailTemplate(
        '🚚 Order Shipped!',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Your order <strong>#' . $orderId . '</strong> has been <strong style="color:#2563EB;">shipped</strong> and is on its way!</p>
        <p>You can track your order\'s delivery status in real-time.</p>',
        'View Order', 'http://localhost/demo/pages/profile.php?tab=orders'
    );
}

function emailOrderDelivered($userName, $orderId) {
    return buildEmailTemplate(
        '📦 Order Delivered!',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Your order <strong>#' . $orderId . '</strong> has been <strong style="color:#059669;">delivered</strong> successfully!</p>
        <p>We hope you enjoy your books. Happy reading! 📚</p>',
        'Browse More Books', 'http://localhost/demo/pages/books.php'
    );
}

function emailOrderCancelled($userName, $orderId) {
    return buildEmailTemplate(
        '🚫 Order Cancelled',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>Your order <strong>#' . $orderId . '</strong> has been <strong style="color:#DC2626;">cancelled</strong>.</p>
        <p>If a payment was made, a refund will be processed within 5-7 business days.</p>'
    );
}

function emailWithdrawalApproved($writerName, $amount) {
    return buildEmailTemplate(
        '💰 Withdrawal Approved',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your withdrawal request for <strong style="color:#059669;">₹' . number_format($amount, 0) . '</strong> has been approved and is being processed.</p>
        <p>The amount will be transferred to your registered bank account.</p>'
    );
}

function emailWithdrawalRejected($writerName, $amount) {
    return buildEmailTemplate(
        'Withdrawal Rejected',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Your withdrawal request for <strong>₹' . number_format($amount, 0) . '</strong> has been <strong style="color:#DC2626;">rejected</strong>.</p>
        <p>Please contact admin if you have questions about this decision.</p>'
    );
}

function emailRefundProcessed($userName, $orderId, $amount) {
    return buildEmailTemplate(
        '💸 Refund Processed',
        '<p>Hello ' . htmlspecialchars($userName) . ',</p>
        <p>A refund of <strong>₹' . number_format($amount, 0) . '</strong> has been initiated for your order <strong>#' . $orderId . '</strong>.</p>
        <p>Please allow 5-7 business days for the refund to reflect in your account.</p>'
    );
}

function emailEarningsAvailable($writerName, $amount) {
    return buildEmailTemplate(
        '💵 Earnings Now Available!',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Great news! Your earnings of <strong style="color:#059669;">₹' . number_format($amount, 0) . '</strong> have cleared the holding period and are now <strong>available for withdrawal</strong>.</p>
        <p style="margin-top:16px;padding:16px;background:#F0FDF4;border-radius:8px;border-left:4px solid #059669;">
            <strong>What\'s next?</strong><br>
            ✅ Go to your Writer Dashboard<br>
            ✅ Click on Withdrawals tab<br>
            ✅ Submit a withdrawal request
        </p>',
        'Go to Dashboard', 'http://localhost/demo/writer/dashboard.php?tab=withdrawals'
    );
}

function emailWithdrawalRequested($writerName, $amount, $method) {
    return buildEmailTemplate(
        '📤 New Withdrawal Request',
        '<p>A new withdrawal request has been submitted:</p>
        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:16px;margin:16px 0;">
            <p style="margin:0 0 8px;"><strong>Writer:</strong> ' . htmlspecialchars($writerName) . '</p>
            <p style="margin:0 0 8px;"><strong>Amount:</strong> ₹' . number_format($amount, 0) . '</p>
            <p style="margin:0;"><strong>Method:</strong> ' . strtoupper(htmlspecialchars($method)) . '</p>
        </div>
        <p>Please review and process this request from the admin panel.</p>',
        'Review Request', 'http://localhost/demo/admin/manage_withdrawals.php'
    );
}

function emailWriterSuggestion($writerName, $chatLink) {
    return buildEmailTemplate(
        '💬 Discussion Required — Your Application',
        '<p>Hello ' . htmlspecialchars($writerName) . ',</p>
        <p>Thank you for your writer application at Readify! Our admin team would like to discuss some details about your application before making a final decision.</p>
        <p style="margin-top:16px;padding:16px;background:#EFF6FF;border-radius:8px;border-left:4px solid #2563EB;">
            <strong>What you can do:</strong><br>
            ✅ Click the link below to open a temporary chat<br>
            ✅ Discuss your application with the admin<br>
            ✅ Provide any additional information requested
        </p>
        <p style="margin-top:16px;padding:12px;background:#FEF3C7;border-radius:8px;font-size:13px;color:#92400E;">
            ⚠️ <strong>This link expires in 24 hours.</strong> Please use it before it expires.
        </p>',
        'Open Chat', $chatLink
    );
}
?>
