<?php
session_start();
include("../includes/db.php");
if(!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);
if(!$order_id) { header("Location: profile.php?tab=orders"); exit; }

// Get order + customer + user info
$order = null;
$stmt = $conn->prepare("SELECT o.*, c.fullname, c.address, c.city, c.pincode, c.mobile, u.email, u.full_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id=? AND o.user_id=?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$order) { echo "<script>alert('Order not found');window.location='profile.php?tab=orders';</script>"; exit; }

// Get payment info
$payment = null;
$ps = $conn->prepare("SELECT * FROM payments WHERE order_id=? LIMIT 1");
$ps->bind_param("i", $order_id); $ps->execute();
$payment = $ps->get_result()->fetch_assoc();
$ps->close();

// Only show invoice for completed/paid orders
$payStatus = strtolower($payment['status'] ?? $order['status'] ?? '');
if($payStatus !== 'completed' && $payStatus !== 'paid' && strtolower($order['status']) !== 'completed') {
    // Also allow COD orders
    $payMethod = strtolower($payment['payment_method'] ?? '');
    if($payMethod !== 'cod') {
        echo "<script>alert('Invoice available only for completed payments.');window.location='profile.php?tab=orders';</script>"; exit;
    }
}

// Get order items with book details
$items = [];
$is = $conn->prepare("SELECT oi.*, b.title, b.author, b.image FROM order_items oi LEFT JOIN books b ON oi.book_id = b.id WHERE oi.order_id=?");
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

include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice <?= $invoice_no; ?> — Readify</title>
<style>
  .invoice-page { padding: 40px 0 80px; }
  .invoice-actions { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
  .invoice-actions a, .invoice-actions button {
    display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px;
    border-radius: 10px; font-size: 0.88rem; font-weight: 600; cursor: pointer;
    text-decoration: none; border: none; font-family: inherit; transition: all 0.2s;
  }
  .btn-download { background: linear-gradient(135deg, #2563EB, #4F46E5); color: #fff; box-shadow: 0 2px 8px rgba(37,99,235,0.25); }
  .btn-download:hover { transform: translateY(-1px); box-shadow: 0 4px 16px rgba(37,99,235,0.35); }
  .btn-print { background: var(--bg-card); color: var(--text-primary); border: 1.5px solid var(--border-color) !important; }
  .btn-print:hover { background: var(--bg-secondary); }
  .btn-email { background: linear-gradient(135deg, #059669, #10B981); color: #fff; box-shadow: 0 2px 8px rgba(5,150,105,0.25); }
  .btn-email:hover { transform: translateY(-1px); }

  .invoice-card {
    background: #fff; border: 1px solid var(--border-color); border-radius: 16px;
    padding: 48px; max-width: 800px; margin: 0 auto;
    box-shadow: 0 4px 24px rgba(0,0,0,0.06);
  }
  .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; padding-bottom: 24px; border-bottom: 2px solid #F1F5F9; }
  .invoice-brand h1 { font-size: 1.6rem; font-weight: 800; color: #000; margin-bottom: 4px; }
  .invoice-brand h1 span { color: #000; }
  .invoice-brand p { font-size: 0.8rem; color: #333; }
  .invoice-meta { text-align: right; }
  .invoice-meta .inv-no { font-size: 1.1rem; font-weight: 700; color: #000; margin-bottom: 4px; }
  .invoice-meta .inv-date { font-size: 0.82rem; color: #333; }

  .invoice-parties { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 32px; }
  .party-box h4 { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #555; margin-bottom: 8px; }
  .party-box p { font-size: 0.85rem; color: #000; line-height: 1.6; margin: 0; }
  .party-box .name { font-weight: 700; font-size: 0.95rem; color: #000; }

  .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .invoice-table thead th {
    text-align: left; padding: 12px 16px; font-size: 0.72rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px; color: #000;
    background: transparent; border-bottom: 2px solid #000;
  }
  .invoice-table thead th:last-child, .invoice-table tbody td:last-child { text-align: right; }
  .invoice-table tbody td { padding: 14px 16px; font-size: 0.88rem; color: #000; border-bottom: 1px solid #ddd; }
  .invoice-table tbody tr:hover { background: #FAFBFC; }

  .invoice-totals { display: flex; justify-content: flex-end; }
  .totals-box { width: 280px; }
  .totals-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 0.88rem; color: #000; }
  .totals-row.grand {
    font-size: 1.15rem; font-weight: 800; color: #000;
    border-top: 2px solid #000; padding-top: 14px; margin-top: 8px;
  }
  .totals-row .gst-label { font-size: 0.75rem; color: #555; }

  .invoice-footer { margin-top: 40px; padding-top: 24px; border-top: 1px solid #ddd; text-align: center; }
  .invoice-footer .payment-badge {
    display: inline-flex; align-items: center; gap: 6px; padding: 8px 20px;
    border-radius: 20px; font-size: 0.8rem; font-weight: 700; margin-bottom: 12px;
  }
  .payment-badge.success { background: #D1FAE5; color: #059669; }
  .payment-badge.pending { background: #FEF3C7; color: #D97706; }
  .invoice-footer .thankyou { font-size: 0.82rem; color: #555; }

  .email-status { display: none; margin-top: 12px; padding: 10px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 500; }
  .email-status.success { display: block; background: #D1FAE5; color: #059669; }
  .email-status.error { display: block; background: #FEE2E2; color: #DC2626; }

  @media print {
    .invoice-actions, header, footer, nav, .chatbot-container, .invoice-page > .container > a { display: none !important; }
    .invoice-card { box-shadow: none; border: none; padding: 24px; }
    body { background: #fff !important; }
  }
  @media (max-width: 576px) {
    .invoice-card { padding: 24px 16px; }
    .invoice-header { flex-direction: column; gap: 16px; }
    .invoice-meta { text-align: left; }
    .invoice-parties { grid-template-columns: 1fr; gap: 16px; }
  }
</style>
</head>
<body>

<section class="invoice-page">
  <div class="container">
    <a href="profile.php?tab=orders" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-muted);font-size:0.88rem;margin-bottom:20px;text-decoration:none;"><i class="fas fa-arrow-left"></i> Back to Orders</a>

    <div class="invoice-actions">
      <a href="generate_invoice_pdf.php?order_id=<?= $order_id; ?>" class="btn-download"><i class="fas fa-download"></i> Download PDF</a>
      <button onclick="window.print();" class="btn-print"><i class="fas fa-print"></i> Print Invoice</button>
      <button onclick="sendInvoiceEmail(<?= $order_id; ?>)" class="btn-email" id="emailBtn"><i class="fas fa-envelope"></i> Email Invoice</button>
    </div>
    <div class="email-status" id="emailStatus"></div>

    <div class="invoice-card" id="invoiceCard">
      <!-- Header -->
      <div class="invoice-header">
        <div class="invoice-brand">
          <h1>📚 Read<span>ify</span></h1>
          <p>Your Book Marketplace</p>
        </div>
        <div class="invoice-meta">
          <div class="inv-no"><?= $invoice_no; ?></div>
          <div class="inv-date"><?= $invoice_date; ?></div>
          <div style="font-size:0.78rem;color:#94A3B8;margin-top:4px;">Order #<?= $order_id; ?></div>
        </div>
      </div>

      <!-- Bill To / From -->
      <div class="invoice-parties">
        <div class="party-box">
          <h4>From</h4>
          <p class="name">Readify Book Store</p>
          <p>readify@bookstore.com<br>www.readify.com</p>
        </div>
        <div class="party-box">
          <h4>Bill To</h4>
          <p class="name"><?= htmlspecialchars($order['fullname'] ?? $order['full_name']); ?></p>
          <p>
            <?= htmlspecialchars($order['email']); ?><br>
            <?= htmlspecialchars($order['address'] ?? ''); ?><?= !empty($order['city']) ? ', ' . htmlspecialchars($order['city']) : ''; ?><?= !empty($order['pincode']) ? ' - ' . htmlspecialchars($order['pincode']) : ''; ?><br>
            <?php if(!empty($order['mobile'])): ?>📞 <?= htmlspecialchars($order['mobile']); ?><?php endif; ?>
          </p>
        </div>
      </div>

      <!-- Items Table -->
      <table class="invoice-table">
        <thead>
          <tr><th>#</th><th>Book</th><th>Author</th><th>Qty</th><th>Price</th><th>Total</th></tr>
        </thead>
        <tbody>
          <?php $i=1; foreach($items as $it): $line_total = $it['price'] * $it['quantity']; ?>
          <tr>
            <td><?= $i++; ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($it['title']); ?></td>
            <td><?= htmlspecialchars($it['author'] ?? 'N/A'); ?></td>
            <td><?= $it['quantity']; ?></td>
            <td>₹<?= number_format($it['price'], 2); ?></td>
            <td>₹<?= number_format($line_total, 2); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Totals -->
      <div class="invoice-totals">
        <div class="totals-box">
          <div class="totals-row"><span>Subtotal</span><span>₹<?= number_format($subtotal, 2); ?></span></div>
          <div class="totals-row"><span>GST <span class="gst-label">(<?= $gst_rate; ?>%)</span></span><span>₹<?= number_format($gst_amount, 2); ?></span></div>
          <div class="totals-row grand"><span>Total</span><span>₹<?= number_format($total, 2); ?></span></div>
        </div>
      </div>

      <!-- Footer -->
      <div class="invoice-footer">
        <?php
          $pMethod = $payment['payment_method'] ?? 'N/A';
          $pStatus = ucfirst($payment['status'] ?? $order['status']);
          $badgeClass = (strtolower($payment['status'] ?? '') === 'completed' || strtolower($payment['status'] ?? '') === 'paid') ? 'success' : 'pending';
        ?>
        <div class="payment-badge <?= $badgeClass; ?>">
          <i class="fas fa-<?= $badgeClass === 'success' ? 'check-circle' : 'clock'; ?>"></i>
          <?= $pStatus; ?> — <?= $pMethod === 'cod' ? 'Cash on Delivery' : ucfirst($pMethod); ?>
        </div>
        <p class="thankyou">Thank you for shopping with Readify! 📚</p>
      </div>
    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>

<script>
function sendInvoiceEmail(orderId) {
  const btn = document.getElementById('emailBtn');
  const statusDiv = document.getElementById('emailStatus');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
  statusDiv.className = 'email-status';
  statusDiv.style.display = 'none';

  fetch('send_invoice_email.php?order_id=' + orderId)
    .then(r => r.json())
    .then(data => {
      statusDiv.style.display = 'block';
      if(data.success) {
        statusDiv.className = 'email-status success';
        statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
      } else {
        statusDiv.className = 'email-status error';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
      }
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-envelope"></i> Email Invoice';
    })
    .catch(err => {
      statusDiv.style.display = 'block';
      statusDiv.className = 'email-status error';
      statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Failed to send email.';
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-envelope"></i> Email Invoice';
    });
}
</script>
</body>
</html>
