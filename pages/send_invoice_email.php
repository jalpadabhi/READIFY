<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
include("../includes/db.php");
include_once("../includes/email_helper.php");

use Dompdf\Dompdf;
use Dompdf\Options;

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);
if(!$order_id) { echo json_encode(['success'=>false,'message'=>'Invalid order ID']); exit; }

// Get order + customer + user info
$stmt = $conn->prepare("SELECT o.*, c.fullname, c.address, c.city, c.pincode, c.mobile, u.email, u.full_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id=? AND o.user_id=?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$order) { echo json_encode(['success'=>false,'message'=>'Order not found']); exit; }

// Get payment info
$payment = null;
$ps = $conn->prepare("SELECT * FROM payments WHERE order_id=? LIMIT 1");
$ps->bind_param("i", $order_id); $ps->execute();
$payment = $ps->get_result()->fetch_assoc();
$ps->close();

// Get order items
$items = [];
$is = $conn->prepare("SELECT oi.*, b.title, b.author FROM order_items oi LEFT JOIN books b ON oi.book_id = b.id WHERE oi.order_id=?");
$is->bind_param("i", $order_id); $is->execute();
$ir = $is->get_result();
while($row = $ir->fetch_assoc()) $items[] = $row;
$is->close();

// Calculate totals
$subtotal = 0;
foreach($items as $it) { $subtotal += $it['price'] * $it['quantity']; }
$gst_rate = 5;
$gst_amount = round($subtotal * $gst_rate / 100, 2);
$total = $subtotal + $gst_amount;

$invoice_date = date('d M Y, h:i A', strtotime($order['created_at']));
$invoice_no = 'INV-' . str_pad($order_id, 6, '0', STR_PAD_LEFT);
$pMethod = $payment['payment_method'] ?? 'N/A';
$pStatus = ucfirst($payment['status'] ?? $order['status']);

$billName = htmlspecialchars($order['fullname'] ?? $order['full_name']);

// Build items for email and PDF
$itemsHtml = '';
$i = 1;
foreach($items as $it) {
    $line_total = $it['price'] * $it['quantity'];
    $itemsHtml .= '<tr>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;">' . $i++ . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;font-weight:600;">' . htmlspecialchars($it['title']) . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;text-align:center;">' . $it['quantity'] . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;text-align:right;">Rs.' . number_format($it['price'] * $it['quantity'], 2) . '</td>
    </tr>';
}

// --- Generate PDF ---
$pdfHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color: #1E293B; margin: 0; padding: 24px; }
  .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .items-table thead th { text-align: left; padding: 10px 12px; font-size: 10px; font-weight: bold; text-transform: uppercase; color: #64748B; background: #F8FAFC; border-bottom: 2px solid #E2E8F0; }
  .totals td { padding: 6px 12px; font-size: 13px; color: #475569; }
  .totals .grand td { font-size: 16px; font-weight: bold; color: #1E293B; border-top: 2px solid #E2E8F0; padding-top: 12px; }
</style></head><body>
<table style="width:100%;margin-bottom:28px;padding-bottom:20px;border-bottom:2px solid #E2E8F0;"><tr>
  <td><div style="font-size:22px;font-weight:bold;">Readify</div><div style="font-size:11px;color:#64748B;">Your Book Marketplace</div></td>
  <td style="text-align:right;"><div style="font-size:16px;font-weight:bold;color:#2563EB;">' . $invoice_no . '</div><div style="font-size:11px;color:#64748B;">' . $invoice_date . '</div><div style="font-size:10px;color:#94A3B8;">Order #' . $order_id . '</div></td>
</tr></table>
<table style="width:100%;margin-bottom:24px;"><tr>
  <td style="width:50%;vertical-align:top;"><div style="font-size:10px;font-weight:bold;text-transform:uppercase;color:#94A3B8;margin-bottom:6px;">From</div><div style="font-size:14px;font-weight:bold;">Readify Book Store</div><div style="font-size:12px;color:#475569;">readify@bookstore.com</div></td>
  <td style="width:50%;vertical-align:top;"><div style="font-size:10px;font-weight:bold;text-transform:uppercase;color:#94A3B8;margin-bottom:6px;">Bill To</div><div style="font-size:14px;font-weight:bold;">' . $billName . '</div><div style="font-size:12px;color:#475569;">' . htmlspecialchars($order['email']) . '<br>' . htmlspecialchars($order['address'] ?? '') . '</div></td>
</tr></table>
<table class="items-table"><thead><tr><th>#</th><th>Book</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Total</th></tr></thead><tbody>' . $itemsHtml . '</tbody></table>
<table class="totals" style="margin-left:auto;width:280px;">
  <tr><td>Subtotal</td><td style="text-align:right;">Rs.' . number_format($subtotal, 2) . '</td></tr>
  <tr><td>GST (' . $gst_rate . '%)</td><td style="text-align:right;">Rs.' . number_format($gst_amount, 2) . '</td></tr>
  <tr class="grand"><td>Total</td><td style="text-align:right;">Rs.' . number_format($total, 2) . '</td></tr>
</table>
<div style="margin-top:32px;padding-top:16px;border-top:1px solid #E2E8F0;text-align:center;">
  <span style="display:inline-block;padding:6px 16px;border-radius:16px;font-size:11px;font-weight:bold;background:#D1FAE5;color:#059669;">' . $pStatus . ' — ' . ($pMethod === 'cod' ? 'Cash on Delivery' : ucfirst($pMethod)) . '</span>
  <p style="font-size:11px;color:#94A3B8;margin-top:8px;">Thank you for shopping with Readify!</p>
</div></body></html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($pdfHtml);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdfContent = $dompdf->output();

// --- Send Email with PDF attachment ---
$env = loadEnv();
$mail = new \PHPMailer\PHPMailer\PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $env['SMTP_HOST'] ?? 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $env['SMTP_USER'] ?? '';
    $mail->Password   = $env['SMTP_PASS'] ?? ($env['SMTP_SECREATE_KEY'] ?? '');
    $mail->SMTPSecure = ($env['SMTP_SECURE'] ?? 'tls') === 'tls' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = intval($env['SMTP_PORT'] ?? 587);

    $mail->setFrom(
        $env['SMTP_FROM'] ?? $env['SMTP_USER'] ?? 'noreply@readify.com',
        $env['SMTP_FROM_NAME'] ?? 'Readify Book Store'
    );

    $mail->addAddress($order['email']);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Subject = 'Invoice ' . $invoice_no . ' — Order #' . $order_id . ' — Readify';

    // Attach PDF
    $mail->addStringAttachment($pdfContent, 'invoice_' . $order_id . '.pdf', 'base64', 'application/pdf');

    // Email body
    $mail->Body = buildEmailTemplate(
        'Invoice ' . $invoice_no,
        '<p>Hello ' . $billName . ',</p>
        <p>Please find your invoice for <strong>Order #' . $order_id . '</strong> attached to this email.</p>
        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:16px;margin:16px 0;">
            <p style="margin:0 0 8px;"><strong>Invoice No:</strong> ' . $invoice_no . '</p>
            <p style="margin:0 0 8px;"><strong>Order ID:</strong> #' . $order_id . '</p>
            <p style="margin:0 0 8px;"><strong>Total Amount:</strong> Rs.' . number_format($total, 2) . '</p>
            <p style="margin:0 0 8px;"><strong>Payment:</strong> ' . $pStatus . ' (' . ($pMethod === 'cod' ? 'Cash on Delivery' : ucfirst($pMethod)) . ')</p>
            <p style="margin:0;"><strong>Date:</strong> ' . $invoice_date . '</p>
        </div>
        <p>Thank you for shopping with Readify!</p>',
        'View Invoice', 'http://localhost/demo/pages/invoice.php?order_id=' . $order_id
    );

    $mail->AltBody = "Invoice $invoice_no for Order #$order_id. Total: Rs." . number_format($total, 2) . ". Thank you for shopping with Readify!";

    $mail->send();

    // Log the email
    logEmail($conn, $user_id, $order['email'], 'Invoice ' . $invoice_no, 'Invoice sent for Order #' . $order_id, 'sent');

    echo json_encode(['success' => true, 'message' => 'Invoice sent to ' . $order['email'] . ' successfully!']);
} catch (\Exception $e) {
    logEmail($conn, $user_id, $order['email'], 'Invoice ' . $invoice_no, 'Failed to send invoice: ' . $e->getMessage(), 'failed');
    echo json_encode(['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()]);
}
