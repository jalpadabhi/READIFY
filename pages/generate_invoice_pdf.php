<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
include("../includes/db.php");

use Dompdf\Dompdf;
use Dompdf\Options;

if(!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);
if(!$order_id) { die("Invalid order ID"); }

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
if(!$order) { die("Order not found"); }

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

// Build items rows
$itemsHtml = '';
$i = 1;
foreach($items as $it) {
    $line_total = $it['price'] * $it['quantity'];
    $itemsHtml .= '<tr>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;">' . $i++ . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;font-weight:600;">' . htmlspecialchars($it['title']) . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;">' . htmlspecialchars($it['author'] ?? 'N/A') . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;text-align:center;">' . $it['quantity'] . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;text-align:right;">Rs.' . number_format($it['price'], 2) . '</td>
        <td style="padding:10px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;text-align:right;">Rs.' . number_format($line_total, 2) . '</td>
    </tr>';
}

$billName = htmlspecialchars($order['fullname'] ?? $order['full_name']);
$billEmail = htmlspecialchars($order['email']);
$billAddress = htmlspecialchars($order['address'] ?? '');
$billCity = htmlspecialchars($order['city'] ?? '');
$billPincode = htmlspecialchars($order['pincode'] ?? '');
$billMobile = htmlspecialchars($order['mobile'] ?? '');

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color: #1E293B; margin: 0; padding: 24px; }
  .header { display: flex; justify-content: space-between; margin-bottom: 28px; padding-bottom: 20px; border-bottom: 2px solid #E2E8F0; }
  .brand { font-size: 22px; font-weight: bold; color: #1E293B; }
  .brand span { color: #818CF8; }
  .meta { text-align: right; }
  .inv-no { font-size: 16px; font-weight: bold; color: #2563EB; }
  .inv-date { font-size: 11px; color: #64748B; margin-top: 4px; }
  .parties { margin-bottom: 24px; }
  .parties table { width: 100%; }
  .parties td { width: 50%; vertical-align: top; padding: 0 8px; }
  .party-label { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; margin-bottom: 6px; }
  .party-name { font-size: 14px; font-weight: bold; color: #1E293B; margin-bottom: 4px; }
  .party-detail { font-size: 12px; color: #475569; line-height: 1.6; }
  .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .items-table thead th { text-align: left; padding: 10px 12px; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #64748B; background: #F8FAFC; border-bottom: 2px solid #E2E8F0; }
  .items-table thead th:last-child { text-align: right; }
  .totals { width: 100%; }
  .totals td { padding: 6px 12px; font-size: 13px; color: #475569; }
  .totals .grand td { font-size: 16px; font-weight: bold; color: #1E293B; border-top: 2px solid #E2E8F0; padding-top: 12px; }
  .footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid #E2E8F0; text-align: center; }
  .payment-badge { display: inline-block; padding: 6px 16px; border-radius: 16px; font-size: 11px; font-weight: bold; }
  .payment-badge.success { background: #D1FAE5; color: #059669; }
  .payment-badge.pending { background: #FEF3C7; color: #D97706; }
  .thankyou { font-size: 11px; color: #94A3B8; margin-top: 8px; }
</style>
</head><body>

<table style="width:100%;margin-bottom:28px;padding-bottom:20px;border-bottom:2px solid #E2E8F0;">
<tr>
  <td><div class="brand">Readify</div><div style="font-size:11px;color:#64748B;">Your Book Marketplace</div></td>
  <td style="text-align:right;">
    <div class="inv-no">' . $invoice_no . '</div>
    <div class="inv-date">' . $invoice_date . '</div>
    <div style="font-size:10px;color:#94A3B8;margin-top:4px;">Order #' . $order_id . '</div>
  </td>
</tr>
</table>

<div class="parties">
<table><tr>
  <td>
    <div class="party-label">From</div>
    <div class="party-name">Readify Book Store</div>
    <div class="party-detail">readify@bookstore.com<br>www.readify.com</div>
  </td>
  <td>
    <div class="party-label">Bill To</div>
    <div class="party-name">' . $billName . '</div>
    <div class="party-detail">' . $billEmail . '<br>' . $billAddress . ($billCity ? ', ' . $billCity : '') . ($billPincode ? ' - ' . $billPincode : '') .
    ($billMobile ? '<br>Phone: ' . $billMobile : '') . '</div>
  </td>
</tr></table>
</div>

<table class="items-table">
<thead><tr><th>#</th><th>Book</th><th>Author</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Price</th><th style="text-align:right;">Total</th></tr></thead>
<tbody>' . $itemsHtml . '</tbody>
</table>

<table class="totals" style="margin-left:auto;width:280px;">
  <tr><td>Subtotal</td><td style="text-align:right;">Rs.' . number_format($subtotal, 2) . '</td></tr>
  <tr><td>GST (' . $gst_rate . '%)</td><td style="text-align:right;">Rs.' . number_format($gst_amount, 2) . '</td></tr>
  <tr class="grand"><td>Total</td><td style="text-align:right;">Rs.' . number_format($total, 2) . '</td></tr>
</table>

<div class="footer">
  <span class="payment-badge ' . ((strtolower($payment['status'] ?? '') === 'completed') ? 'success' : 'pending') . '">' . $pStatus . ' — ' . ($pMethod === 'cod' ? 'Cash on Delivery' : ucfirst($pMethod)) . '</span>
  <p class="thankyou">Thank you for shopping with Readify!</p>
</div>

</body></html>';

// Generate PDF
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'invoice_' . $order_id . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
